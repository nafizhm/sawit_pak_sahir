<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\FinancialTransaction;
use App\Models\Plot;
use App\Models\TransactionCategory;
use App\Support\AttachmentStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinancialTransactionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['finance_transactions', 'read']);
        $month = $this->selectedMonth($request);
        $type = $request->validate(['type' => ['nullable', Rule::in(array_keys(TransactionCategory::TYPES))]])['type'] ?? null;
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $transactions = FinancialTransaction::with(['category', 'plot', 'salePayment', 'workerDebt.worker', 'workerSharePayment'])
            ->addSelect(['worker_name' => Assignment::query()
                ->select('workers.name')
                ->join('workers', 'workers.id', '=', 'assignments.worker_id')
                ->whereColumn('assignments.plot_id', 'financial_transactions.plot_id')
                ->whereColumn('assignments.starts_on', '<=', 'financial_transactions.transaction_date')
                ->where(fn (Builder $assignments) => $assignments->whereNull('assignments.ends_on')
                    ->orWhereColumn('assignments.ends_on', '>=', 'financial_transactions.transaction_date'))
                ->orderByDesc('assignments.starts_on')
                ->limit(1)])
            ->whereBetween('transaction_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->latest('transaction_date')->latest('id')->get();
        $income = $transactions->filter(fn (FinancialTransaction $transaction): bool => $transaction->category->type === 'income')->sum('amount');
        $expense = $transactions->filter(fn (FinancialTransaction $transaction): bool => $transaction->category->type === 'expense')->sum('amount');
        if ($type !== null) {
            $transactions = $transactions->filter(fn (FinancialTransaction $transaction): bool => $transaction->category->type === $type)->values();
        }

        return view($request->ajax() ? 'admin.finance.transaction-list' : 'admin.finance.transactions', [
            'month' => $month, 'type' => $type, 'transactions' => $transactions,
            'income' => $income, 'expense' => $expense, 'balance' => $income - $expense,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('menu-access', ['finance_transactions', 'create']);

        $date = $request->validate(['date' => 'sometimes|required|date_format:Y-m-d'])['date'] ?? today()->toDateString();

        return $this->form(new FinancialTransaction(['transaction_date' => $date]));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_transactions', 'create']);

        return $this->save($request, new FinancialTransaction);
    }

    public function edit(FinancialTransaction $transaction): View
    {
        Gate::authorize('menu-access', ['finance_transactions', 'update']);

        return $this->form($transaction);
    }

    public function update(Request $request, FinancialTransaction $transaction): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_transactions', 'update']);

        return $this->save($request, $transaction);
    }

    public function destroy(FinancialTransaction $transaction): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_transactions', 'delete']);
        $path = DB::transaction(function () use ($transaction): ?string {
            $transaction = FinancialTransaction::lockForUpdate()->findOrFail($transaction->id);
            if ($transaction->worker_debt_id !== null) {
                throw ValidationException::withMessages(['transaction' => 'Kelola pengeluaran pupuk ini melalui tagihan pekerja agar utang dan buku kas tetap konsisten.']);
            }
            if ($transaction->harvest_sale_id !== null) {
                throw ValidationException::withMessages(['transaction' => 'Kelola biaya kirim ini melalui status pengiriman di Penjualan Hasil Panen.']);
            }
            if ($transaction->salePayment()->exists()) {
                throw ValidationException::withMessages(['transaction' => 'Kelola pembayaran ini melalui menu Penjualan Hasil Panen.']);
            }
            if ($transaction->workerSharePayment()->exists()) {
                throw ValidationException::withMessages(['transaction' => 'Kelola pencairan ini melalui slip bagi hasil pekerja.']);
            }
            $path = $transaction->attachment_path;
            $transaction->delete();

            return $path;
        });
        if ($path) {
            Storage::disk('attachments')->delete($path);
        }

        return response()->json(['message' => 'Transaksi berhasil dihapus.']);
    }

    public function attachment(FinancialTransaction $transaction): StreamedResponse
    {
        Gate::authorize('menu-access', ['finance_transactions', 'read']);
        abort_unless($transaction->attachment_path, 404);
        $disk = AttachmentStorage::readableDisk($transaction->attachment_path);
        abort_unless($disk->exists($transaction->attachment_path), 404);
        $mimeType = $disk->mimeType($transaction->attachment_path) ?: $transaction->attachment_mime;

        return $disk->response($transaction->attachment_path, basename($transaction->attachment_path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function selectedDate(Request $request): string
    {
        return $request->validate(['date' => 'sometimes|required|date_format:Y-m-d'])['date'] ?? today()->toDateString();
    }

    private function selectedMonth(Request $request): string
    {
        return $request->validate(['month' => 'sometimes|required|date_format:Y-m'])['month'] ?? today()->format('Y-m');
    }

    private function form(FinancialTransaction $transaction): View
    {
        return view('admin.finance.modal', [
            'item' => $transaction, 'title' => $transaction->exists ? 'Edit Transaksi' : 'Tambah Transaksi',
            'action' => $transaction->exists ? route('finance.transactions.update', $transaction) : route('finance.transactions.store'),
            'fields' => 'admin.finance.transaction-fields',
            'categories' => TransactionCategory::where('active', true)->orWhere('id', $transaction->transaction_category_id)->orderBy('type')->orderBy('name')->get(),
            'plots' => Plot::where('active', true)->orWhere('id', $transaction->plot_id)->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, FinancialTransaction $transaction): JsonResponse
    {
        if (is_string($request->input('amount')) && preg_match('/^\d{1,3}(\.\d{3})+$/D', $request->input('amount'))) {
            $request->merge(['amount' => str_replace('.', '', $request->input('amount'))]);
        }
        $data = $request->validate([
            'transaction_type' => ['required', Rule::in(array_keys(TransactionCategory::TYPES))],
            'transaction_date' => 'required|date_format:Y-m-d',
            'transaction_category_id' => 'required|integer|exists:transaction_categories,id',
            'plot_id' => 'nullable|integer|exists:plots,id|prohibited_unless:transaction_type,expense',
            'amount' => 'required|integer|min:1|max:999999999999',
            'description' => 'required|string|max:500',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [], ['transaction_type' => 'jenis transaksi', 'transaction_date' => 'tanggal', 'transaction_category_id' => 'kategori', 'plot_id' => 'bidang', 'amount' => 'nominal', 'description' => 'keterangan', 'attachment' => 'lampiran']);

        $type = $data['transaction_type'];
        unset($data['transaction_type'], $data['attachment']);
        $newPath = null;
        $oldPath = null;
        $file = $request->file('attachment');
        if ($file) {
            $newPath = $file->store('transaction-attachments', 'attachments');
            if (! $newPath) {
                throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan. Silakan coba lagi.']);
            }
        }

        try {
            DB::transaction(function () use ($request, $transaction, $data, $type, $file, $newPath, &$oldPath): void {
                $category = TransactionCategory::lockForUpdate()->findOrFail($data['transaction_category_id']);
                $transaction = $transaction->exists ? FinancialTransaction::lockForUpdate()->findOrFail($transaction->id) : $transaction;
                if ($transaction->worker_debt_id !== null) {
                    throw ValidationException::withMessages(['transaction' => 'Kelola pengeluaran pupuk ini melalui tagihan pekerja agar utang dan buku kas tetap konsisten.']);
                }
                if ($transaction->exists && $transaction->harvest_sale_id !== null) {
                    throw ValidationException::withMessages(['transaction' => 'Kelola biaya kirim ini melalui status pengiriman di Penjualan Hasil Panen.']);
                }
                if ($transaction->exists && $transaction->salePayment()->exists()) {
                    throw ValidationException::withMessages(['transaction' => 'Kelola pembayaran ini melalui menu Penjualan Hasil Panen.']);
                }
                if ($transaction->exists && $transaction->workerSharePayment()->exists()) {
                    throw ValidationException::withMessages(['transaction' => 'Kelola pencairan ini melalui slip bagi hasil pekerja.']);
                }
                if (! $category->active && $transaction->transaction_category_id !== $category->id) {
                    throw ValidationException::withMessages(['transaction_category_id' => 'Pilih kategori aktif untuk transaksi baru.']);
                }
                if ($category->type !== $type) {
                    throw ValidationException::withMessages(['transaction_category_id' => 'Kategori tidak sesuai dengan jenis transaksi yang dipilih.']);
                }
                if ($transaction->plot_id && $category->type !== 'expense') {
                    throw ValidationException::withMessages(['transaction_category_id' => 'Biaya operasional harus tetap menggunakan kategori pengeluaran.']);
                }
                $plotId = $type === 'expense' ? (array_key_exists('plot_id', $data) ? $data['plot_id'] : $transaction->plot_id) : null;
                if ($plotId !== null) {
                    $plot = Plot::lockForUpdate()->findOrFail($plotId);
                    if (! $plot->active && $transaction->plot_id !== $plot->id) {
                        throw ValidationException::withMessages(['plot_id' => 'Pilih bidang aktif.']);
                    }
                    if (! $transaction->exists || $transaction->plot_id !== $plot->id || $transaction->transaction_date->toDateString() !== $data['transaction_date']) {
                        $transaction->supervisor_id = Assignment::where('plot_id', $plot->id)->onDate($data['transaction_date'])->first()?->supervisor_id;
                    }
                    $transaction->plot_id = $plot->id;
                } else {
                    $transaction->plot_id = null;
                    $transaction->supervisor_id = null;
                }
                if (! $transaction->exists) {
                    $transaction->created_by = $request->user()->id;
                }
                if ($newPath) {
                    $oldPath = $transaction->attachment_path;
                    $transaction->attachment_path = $newPath;
                    $transaction->attachment_mime = $file->getMimeType();
                }
                $values = $data;
                unset($values['plot_id']);
                $transaction->fill($values)->save();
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

        return response()->json(['message' => 'Transaksi berhasil disimpan.']);
    }
}
