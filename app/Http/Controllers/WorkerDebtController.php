<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\FarmInput;
use App\Models\FarmInputMovement;
use App\Models\FinancialTransaction;
use App\Models\TransactionCategory;
use App\Models\Worker;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtInstallment;
use App\Models\WorkerDebtPayment;
use App\Support\AttachmentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WorkerDebtController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['worker_debts', 'read']);
        $filters = $request->validate(['worker_id' => 'nullable|integer|exists:workers,id', 'kind' => 'nullable|in:fertilizer,cash_advance']);
        $workers = Worker::query();
        $movements = FarmInputMovement::with(['worker', 'plot'])->where('kind', 'usage')->whereDoesntHave('correction')->whereDoesntHave('debt');
        if (! $request->user()->is_super_admin && $request->user()->user_type === 'pekerja') {
            $workers->whereKey($request->user()->worker_id ?? 0);
            $movements->where('worker_id', $request->user()->worker_id ?? 0);
        }
        if (! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas') {
            $workers->whereHas('assignments', fn ($query) => $query->where('supervisor_id', $request->user()->supervisor_id ?? 0));
            $movements->where('supervisor_id', $request->user()->supervisor_id ?? 0);
        }
        $query = WorkerDebt::visibleTo($request->user())->with(['worker', 'plot', 'payments', 'financialTransaction', 'installments' => fn ($query) => $query->orderBy('sequence')])
            ->when($filters['worker_id'] ?? null, fn ($query, $id) => $query->where('worker_id', $id))
            ->when($filters['kind'] ?? null, fn ($query, $kind) => $query->where('kind', $kind));
        $summary = (clone $query)->get();

        return view('admin.worker-debts', [
            'debts' => $query->orderByDesc('issued_on')->orderByDesc('id')->paginate(15)->withQueryString(),
            'workers' => $workers->orderBy('name')->get(), 'movements' => $movements->orderByDesc('movement_on')->get(),
            'filters' => $filters, 'balance' => $summary->sum(fn (WorkerDebt $debt) => $debt->balance()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_debts', 'create']);
        $data = $request->validate([
            'worker_id' => 'required|integer|exists:workers,id', 'kind' => 'required|in:fertilizer,cash_advance',
            'issued_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'total_cost' => 'required|integer|min:1|max:999999999999',
            'farm_input_movement_id' => 'nullable|integer|exists:farm_input_movements,id',
            'description' => 'required|string|max:500', 'request_token' => 'required|uuid',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);
        $file = $request->file('attachment');
        $path = $file?->store('transaction-attachments', 'attachments');
        if ($file && ! $path) {
            throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan. Silakan coba lagi.']);
        }
        try {
            $created = DB::transaction(function () use ($request, $data, $file, $path): bool {
                $movement = null;
                if (! empty($data['farm_input_movement_id'])) {
                    $movement = FarmInputMovement::findOrFail($data['farm_input_movement_id']);
                    FarmInput::lockForUpdate()->findOrFail($movement->farm_input_id);
                    $movement = FarmInputMovement::lockForUpdate()->findOrFail($movement->id);
                }
                $worker = Worker::lockForUpdate()->findOrFail($data['worker_id']);
                $duplicate = WorkerDebt::where('request_token', $data['request_token'])->first();
                if ($duplicate) {
                    abort_unless($duplicate->created_by === $request->user()->id && $duplicate->worker_id === $worker->id, 409);

                    return false;
                }
                if (! $worker->active) {
                    throw ValidationException::withMessages(['worker_id' => 'Pilih pekerja aktif.']);
                }
                $assignment = Assignment::where('worker_id', $worker->id)->onDate($data['issued_on'])
                    ->when(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas', fn ($query) => $query->where('supervisor_id', $request->user()->supervisor_id ?? 0))
                    ->orderBy('id')->first();
                abort_if(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas' && ! $assignment, 404);
                if ($movement && ($data['kind'] !== 'fertilizer' || $movement->kind !== 'usage' || $movement->worker_id !== $worker->id
                    || $movement->correction()->exists() || $movement->debt()->exists()
                    || $movement->movement_on->toDateString() > $data['issued_on']
                    || (! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas' && $movement->supervisor_id !== $request->user()->supervisor_id))) {
                    throw ValidationException::withMessages(['farm_input_movement_id' => 'Pemakaian harus milik pekerja ini, belum dibalik atau ditagihkan, dan tidak melewati tanggal tagihan.']);
                }
                $total = $movement ? $movement->totalCost() : (int) $data['total_cost'];
                if ($total < 1 || $total > 999999999999) {
                    throw ValidationException::withMessages(['total_cost' => 'Total biaya harus antara Rp1 dan Rp999.999.999.999.']);
                }
                $principal = $data['kind'] === 'fertilizer' ? intdiv($total + 1, 2) : $total;
                $debt = WorkerDebt::create([
                    'worker_id' => $worker->id, 'worker_name' => $worker->name,
                    'plot_id' => $movement?->plot_id ?? $assignment?->plot_id, 'supervisor_id' => $movement?->supervisor_id ?? $assignment?->supervisor_id,
                    'farm_input_movement_id' => $movement?->id, 'kind' => $data['kind'], 'issued_on' => $data['issued_on'],
                    'total_cost' => $total, 'principal' => $principal, 'description' => $data['description'],
                    'request_token' => $data['request_token'], 'created_by' => $request->user()->id,
                    'attachment_path' => $path ?: null, 'attachment_mime' => $file?->getMimeType(),
                ]);
                if ($debt->kind === 'fertilizer') {
                    $category = TransactionCategory::firstOrCreate(['name' => 'Pembelian Pupuk'], ['type' => 'expense', 'active' => true]);
                    if ($category->type !== 'expense') {
                        throw ValidationException::withMessages(['total_cost' => 'Kategori Pembelian Pupuk harus berjenis pengeluaran.']);
                    }
                    $expense = new FinancialTransaction;
                    $expense->worker_debt_id = $debt->id;
                    $expense->transaction_category_id = $category->id;
                    $expense->transaction_date = $debt->issued_on;
                    $expense->amount = $total;
                    $expense->description = $data['description'];
                    $expense->plot_id = $debt->plot_id;
                    $expense->supervisor_id = $debt->supervisor_id;
                    $expense->created_by = $request->user()->id;
                    $expense->attachment_path = $debt->attachment_path;
                    $expense->attachment_mime = $debt->attachment_mime;
                    $expense->save();
                    $month = Carbon::parse($data['issued_on'])->startOfMonth();
                    for ($index = 0; $index < 4; $index++) {
                        WorkerDebtInstallment::create([
                            'worker_debt_id' => $debt->id, 'sequence' => $index + 1, 'due_month' => $month->copy()->addMonths($index)->toDateString(),
                            'amount' => intdiv($principal, 4) + ($index < $principal % 4 ? 1 : 0),
                        ]);
                    }
                }

                return true;
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('attachments')->delete($path);
            }
            throw $exception;
        }
        if (! $created && $path) {
            Storage::disk('attachments')->delete($path);
        }

        return to_route('worker-debts.index', ['worker_id' => $data['worker_id']])->with('success', 'Tagihan pekerja berhasil dicatat.');
    }

    public function attachment(Request $request, int $debt): StreamedResponse
    {
        Gate::authorize('menu-access', ['worker_debts', 'read']);
        $item = WorkerDebt::visibleTo($request->user())->findOrFail($debt);
        abort_unless($item->attachment_path, 404);
        $disk = AttachmentStorage::readableDisk($item->attachment_path);
        abort_unless($disk->exists($item->attachment_path), 404);

        return $disk->response($item->attachment_path, basename($item->attachment_path), [
            'Content-Type' => $disk->mimeType($item->attachment_path) ?: $item->attachment_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    public function pay(Request $request, int $debt): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_debts', 'update']);
        $data = $request->validate([
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'amount' => 'required|integer|min:1|max:999999999999',
            'method' => 'required|in:cash,transfer', 'notes' => 'nullable|string|max:500', 'request_token' => 'required|uuid',
        ]);
        DB::transaction(function () use ($request, $debt, $data): void {
            $item = WorkerDebt::visibleTo($request->user())->lockForUpdate()->findOrFail($debt);
            $duplicate = WorkerDebtPayment::where('request_token', $data['request_token'])->first();
            if ($duplicate) {
                abort_unless($duplicate->worker_debt_id === $item->id && $duplicate->created_by === $request->user()->id, 409);

                return;
            }
            if ($item->cancelled_at || $item->balance() < $data['amount'] || $data['paid_on'] < $item->issued_on->toDateString()) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran tidak boleh melebihi sisa utang, mendahului tagihan, atau untuk tagihan dibatalkan.']);
            }
            WorkerDebtPayment::create($data + ['worker_debt_id' => $item->id, 'created_by' => $request->user()->id]);
        }, 3);

        return back()->with('success', 'Pembayaran utang berhasil dicatat.');
    }

    public function cancelPayment(Request $request, int $payment): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_debts', 'update']);
        DB::transaction(function () use ($request, $payment): void {
            $item = WorkerDebtPayment::findOrFail($payment);
            WorkerDebt::visibleTo($request->user())->lockForUpdate()->findOrFail($item->worker_debt_id);
            $item = WorkerDebtPayment::lockForUpdate()->findOrFail($payment);
            if ($item->worker_share_slip_id) {
                throw ValidationException::withMessages(['payment' => 'Potongan ini berasal dari slip. Batalkan melalui slip bagi hasil agar catatan tetap konsisten.']);
            }
            if (! $item->cancelled_at) {
                $item->update(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id]);
            }
        }, 3);

        return back()->with('success', 'Pembayaran dibatalkan; saldo utang dipulihkan.');
    }

    public function cancel(Request $request, int $debt): RedirectResponse
    {
        Gate::authorize('menu-access', ['worker_debts', 'update']);
        DB::transaction(function () use ($request, $debt): void {
            $item = WorkerDebt::visibleTo($request->user())->lockForUpdate()->findOrFail($debt);
            if ($item->payments()->whereNull('cancelled_at')->exists()) {
                throw ValidationException::withMessages(['debt' => 'Batalkan pembayaran aktif terlebih dahulu sebelum membatalkan tagihan.']);
            }
            if (! $item->cancelled_at) {
                $item->update(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id]);
                $item->financialTransaction()->delete();
            }
        }, 3);

        return back()->with('success', 'Tagihan dibatalkan. Riwayat tetap tersimpan.');
    }
}
