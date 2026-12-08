<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\HarvestSale;
use App\Models\SalePayment;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalePaymentController extends Controller
{
    public function create(Request $request, int $sale): View
    {
        $item = $this->sale($request, $sale, 'create');

        return view('admin.harvest-sales.payment-modal', ['sale' => $item, 'item' => new SalePayment(['paid_on' => today()->toDateString(), 'method' => 'transfer'])]);
    }

    public function store(Request $request, int $sale): JsonResponse
    {
        return $this->save($request, $this->sale($request, $sale, 'create'), new SalePayment);
    }

    public function edit(Request $request, int $sale, int $payment): View
    {
        $item = $this->sale($request, $sale, 'update');

        return view('admin.harvest-sales.payment-modal', ['sale' => $item, 'item' => $item->payments()->findOrFail($payment)]);
    }

    public function update(Request $request, int $sale, int $payment): JsonResponse
    {
        $item = $this->sale($request, $sale, 'update');

        return $this->save($request, $item, $item->payments()->findOrFail($payment));
    }

    public function destroy(Request $request, int $sale, int $payment): JsonResponse
    {
        $item = $this->sale($request, $sale, 'delete');
        DB::transaction(function () use ($request, $item, $payment): void {
            $sale = HarvestSale::visibleTo($request->user())->lockForUpdate()->findOrFail($item->id);
            $payment = $sale->payments()->lockForUpdate()->findOrFail($payment);
            $ledger = FinancialTransaction::lockForUpdate()->findOrFail($payment->financial_transaction_id);
            $payment->delete();
            $ledger->delete();
        });

        return response()->json(['message' => 'Pembayaran dan pemasukan terkait berhasil dihapus.']);
    }

    private function sale(Request $request, int $id, string $action): HarvestSale
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        Gate::authorize('menu-access', ['sale_payments', $action]);

        return HarvestSale::visibleTo($request->user())->with('harvest')->withSum('payments', 'amount')->findOrFail($id);
    }

    private function save(Request $request, HarvestSale $sale, SalePayment $payment): JsonResponse
    {
        if (is_string($request->input('amount')) && preg_match('/^\d{1,3}(\.\d{3})+$/D', $request->input('amount'))) {
            $request->merge(['amount' => str_replace('.', '', $request->input('amount'))]);
        }
        $data = $request->validate([
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'amount' => 'required|integer|min:1|max:999999999999',
            'method' => ['required', Rule::in(array_keys(SalePayment::METHODS))], 'reference' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:500',
        ], [], ['paid_on' => 'tanggal pembayaran', 'amount' => 'jumlah pembayaran', 'method' => 'metode pembayaran']);
        DB::transaction(function () use ($request, $sale, $payment, $data): void {
            $sale = HarvestSale::visibleTo($request->user())->with('harvest')->lockForUpdate()->findOrFail($sale->id);
            if ($payment->exists) {
                $payment = $sale->payments()->lockForUpdate()->findOrFail($payment->id);
            }
            if (Carbon::parse($data['paid_on'])->lt($sale->sale_date)) {
                throw ValidationException::withMessages(['paid_on' => 'Pembayaran tidak boleh sebelum tanggal penjualan.']);
            }
            $otherPaid = (int) $sale->payments()->when($payment->exists, fn (Builder $query) => $query->whereKeyNot($payment->id))->lockForUpdate()->get(['amount'])->sum('amount');
            if ((int) $data['amount'] > $sale->total_amount - $otherPaid) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran melebihi sisa tagihan invoice.']);
            }
            if ($payment->exists) {
                $ledger = FinancialTransaction::lockForUpdate()->findOrFail($payment->financial_transaction_id);
            } else {
                $category = TransactionCategory::firstOrCreate(['name' => 'Penjualan Hasil Panen'], ['type' => 'income', 'active' => true]);
                if ($category->type !== 'income' || ! $category->active) {
                    throw ValidationException::withMessages(['amount' => 'Aktifkan kategori pemasukan Penjualan Hasil Panen di Keuangan sebelum mencatat pembayaran.']);
                }
                $ledger = new FinancialTransaction;
                $ledger->transaction_category_id = $category->id;
                $ledger->created_by = $request->user()->id;
            }
            $ledger->transaction_date = $data['paid_on'];
            $ledger->amount = $data['amount'];
            $ledger->description = 'Pembayaran '.$sale->invoice_number.' / '.$sale->buyer_name;
            $ledger->plot_id = $sale->harvest->plot_id;
            $ledger->supervisor_id = $sale->harvest->supervisor_id;
            $ledger->save();
            if (! $payment->exists) {
                $payment->harvest_sale_id = $sale->id;
                $payment->financial_transaction_id = $ledger->id;
                $payment->created_by = $request->user()->id;
            }
            $payment->fill($data)->save();
        });

        return response()->json(['message' => 'Pembayaran berhasil disimpan dan dicatat sebagai pemasukan.']);
    }
}
