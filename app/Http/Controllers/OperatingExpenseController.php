<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\FinancialTransaction;
use App\Models\Plot;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\Worker;
use App\Support\AttachmentStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OperatingExpenseController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['operating_expenses', 'read']);
        $request->mergeIfMissing(['date_from' => today()->startOfMonth()->toDateString(), 'date_to' => today()->toDateString()]);
        $filters = $request->validate(['worker_id' => 'nullable|integer|exists:workers,id', 'date_from' => 'required|date_format:Y-m-d', 'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from']);
        $workers = Worker::query()->whereHas('assignments', fn (Builder $assignments) => $assignments
            ->whereIn('plot_id', $this->plots($request->user())->select('id')))->orderBy('name')->get();
        if (! empty($filters['worker_id'])) {
            $workers->firstWhere('id', $filters['worker_id']) ?? abort(404);
        }
        $query = $this->query($request->user(), includeGeneral: true)->whereDate('transaction_date', '>=', $filters['date_from'])->whereDate('transaction_date', '<=', $filters['date_to'])
            ->when($filters['worker_id'] ?? null, fn (Builder $query, $workerId) => $query->whereHas('plot.assignments', fn (Builder $assignments) => $assignments
                ->where('worker_id', $workerId)
                ->whereColumn('assignments.starts_on', '<=', 'financial_transactions.transaction_date')
                ->where(fn (Builder $assignments) => $assignments->whereNull('assignments.ends_on')->orWhereColumn('assignments.ends_on', '>=', 'financial_transactions.transaction_date'))));

        return view($request->ajax() ? 'admin.operating-expenses.list' : 'admin.operating-expenses.index', [
            'filters' => $filters, 'workers' => $workers,
            'total' => (int) (clone $query)->sum('amount'), 'count' => (clone $query)->count(),
            'expenses' => $query->latest('transaction_date')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('menu-access', ['operating_expenses', 'create']);

        return $this->form($request, new FinancialTransaction(['transaction_date' => today()->toDateString()]));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('menu-access', ['operating_expenses', 'create']);

        return $this->save($request, new FinancialTransaction);
    }

    public function edit(Request $request, int $expense): View
    {
        Gate::authorize('menu-access', ['operating_expenses', 'update']);

        return $this->form($request, $this->query($request->user())->findOrFail($expense));
    }

    public function update(Request $request, int $expense): JsonResponse
    {
        Gate::authorize('menu-access', ['operating_expenses', 'update']);

        return $this->save($request, $this->query($request->user())->findOrFail($expense));
    }

    public function destroy(Request $request, int $expense): JsonResponse
    {
        Gate::authorize('menu-access', ['operating_expenses', 'delete']);
        $item = $this->query($request->user())->findOrFail($expense);
        $path = DB::transaction(function () use ($request, $item): ?string {
            $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
            if ($item->worker_debt_id !== null) {
                throw ValidationException::withMessages(['expense' => 'Kelola pengeluaran pupuk ini melalui tagihan pekerja.']);
            }
            if ($item->harvest_sale_id !== null) {
                throw ValidationException::withMessages(['expense' => 'Kelola biaya kirim ini melalui status pengiriman di Penjualan Hasil Panen.']);
            }
            $path = $item->attachment_path;
            $item->delete();

            return $path;
        });
        if ($path) {
            Storage::disk('attachments')->delete($path);
        }

        return response()->json(['message' => 'Biaya operasional berhasil dihapus.']);
    }

    public function attachment(Request $request, int $expense): StreamedResponse
    {
        Gate::authorize('menu-access', ['operating_expenses', 'read']);
        $item = $this->query($request->user(), includeGeneral: true)->findOrFail($expense);
        abort_unless($item->attachment_path, 404);
        $disk = AttachmentStorage::readableDisk($item->attachment_path);
        abort_unless($disk->exists($item->attachment_path), 404);
        $mimeType = $disk->mimeType($item->attachment_path) ?: $item->attachment_mime;

        return $disk->response($item->attachment_path, basename($item->attachment_path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function query(User $user, bool $includeGeneral = false): Builder
    {
        $query = FinancialTransaction::with(['category', 'plot', 'supervisor', 'workerDebt'])
            ->addSelect(['worker_name' => Assignment::query()
                ->select('workers.name')
                ->join('workers', 'workers.id', '=', 'assignments.worker_id')
                ->whereColumn('assignments.plot_id', 'financial_transactions.plot_id')
                ->whereColumn('assignments.starts_on', '<=', 'financial_transactions.transaction_date')
                ->where(fn (Builder $assignments) => $assignments->whereNull('assignments.ends_on')
                    ->orWhereColumn('assignments.ends_on', '>=', 'financial_transactions.transaction_date'))
                ->orderByDesc('assignments.starts_on')
                ->limit(1)])
            ->when(! $includeGeneral, fn (Builder $query) => $query->whereNotNull('plot_id'))
            ->whereNull('worker_share_payment_id')
            ->whereHas('category', fn (Builder $query) => $query->where('type', 'expense'));
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where('supervisor_id', $user->supervisor_id ?? 0);
        }
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->whereHas('plot.assignments', fn (Builder $query) => $query->where('worker_id', $user->worker_id ?? 0));
        }

        return $query;
    }

    private function plots(User $user): Builder
    {
        $query = Plot::query();
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where(fn (Builder $query) => $query->whereHas('assignments', fn (Builder $query) => $query->where('supervisor_id', $user->supervisor_id ?? 0))
                ->orWhereHas('expenses', fn (Builder $query) => $query->where('supervisor_id', $user->supervisor_id ?? 0)));
        }
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->whereHas('assignments', fn (Builder $query) => $query->where('worker_id', $user->worker_id ?? 0));
        }

        return $query;
    }

    private function form(Request $request, FinancialTransaction $item): View
    {
        return view('admin.operating-expenses.modal', [
            'item' => $item,
            'plots' => $this->plots($request->user())->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $item->plot_id))->orderBy('name')->get(),
            'categories' => TransactionCategory::where('type', 'expense')->where('name', '!=', TransactionCategory::WORKER_SHARE_PAYOUT)
                ->where(fn (Builder $query) => $query->where('active', true)->orWhere('id', $item->transaction_category_id))->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, FinancialTransaction $item): JsonResponse
    {
        if (is_string($request->input('amount')) && preg_match('/^\d{1,3}(\.\d{3})+$/D', $request->input('amount'))) {
            $request->merge(['amount' => str_replace('.', '', $request->input('amount'))]);
        }
        $data = $request->validate(['plot_id' => 'required|integer|exists:plots,id', 'transaction_category_id' => 'required|integer|exists:transaction_categories,id',
            'transaction_date' => 'required|date_format:Y-m-d', 'amount' => 'required|integer|min:1|max:999999999999', 'description' => 'required|string|max:500',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120'], [], ['plot_id' => 'bidang', 'transaction_category_id' => 'kategori biaya', 'transaction_date' => 'tanggal', 'amount' => 'nominal', 'description' => 'keterangan', 'attachment' => 'lampiran']);
        unset($data['attachment']);
        $file = $request->file('attachment');
        $newPath = null;
        $oldPath = null;
        if ($file) {
            $newPath = $file->store('transaction-attachments', 'attachments');
            if (! $newPath) {
                throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan.']);
            }
        }
        try {
            DB::transaction(function () use ($request, $item, $data, $file, $newPath, &$oldPath): void {
                $plot = $this->plots($request->user())->lockForUpdate()->findOrFail($data['plot_id']);
                $category = TransactionCategory::lockForUpdate()->findOrFail($data['transaction_category_id']);
                if ($item->exists) {
                    $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
                    if ($item->worker_debt_id !== null) {
                        throw ValidationException::withMessages(['expense' => 'Kelola pengeluaran pupuk ini melalui tagihan pekerja.']);
                    }
                    if ($item->harvest_sale_id !== null) {
                        throw ValidationException::withMessages(['expense' => 'Kelola biaya kirim ini melalui status pengiriman di Penjualan Hasil Panen.']);
                    }
                }
                if (! $plot->active && $item->plot_id !== $plot->id) {
                    throw ValidationException::withMessages(['plot_id' => 'Pilih bidang aktif.']);
                }
                if ($category->type !== 'expense' || (! $category->active && $item->transaction_category_id !== $category->id)) {
                    throw ValidationException::withMessages(['transaction_category_id' => 'Pilih kategori pengeluaran yang aktif.']);
                }
                if ($category->name === TransactionCategory::WORKER_SHARE_PAYOUT) {
                    throw ValidationException::withMessages(['transaction_category_id' => 'Pencairan bagi hasil dicatat melalui slip pekerja, bukan biaya operasional.']);
                }
                if (! $item->exists || $item->plot_id !== $plot->id || $item->transaction_date->toDateString() !== $data['transaction_date']) {
                    $assignment = Assignment::where('plot_id', $plot->id)->onDate($data['transaction_date'])->first();
                    if (! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas' && $assignment?->supervisor_id !== $request->user()->supervisor_id) {
                        throw ValidationException::withMessages(['plot_id' => 'Bidang ini tidak berada dalam pengawasan Anda pada tanggal tersebut.']);
                    }
                    $item->supervisor_id = $assignment?->supervisor_id;
                }
                if (! $item->exists) {
                    $item->created_by = $request->user()->id;
                }
                $item->plot_id = $plot->id;
                if ($newPath) {
                    $oldPath = $item->attachment_path;
                    $item->attachment_path = $newPath;
                    $item->attachment_mime = $file->getMimeType();
                }
                $values = $data;
                unset($values['plot_id']);
                $item->fill($values)->save();
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('attachments')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath) {
            Storage::disk('attachments')->delete($oldPath);
        }

        return response()->json(['message' => 'Biaya operasional berhasil disimpan.']);
    }
}
