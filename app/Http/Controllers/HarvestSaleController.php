<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\FinancialTransaction;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Support\AttachmentStorage;
use App\WorkerShareAccounting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HarvestSaleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $month = $request->validate(['month' => 'sometimes|required|date_format:Y-m'])['month'] ?? today()->format('Y-m');
        $start = Carbon::parse($month.'-01');

        return view($request->ajax() ? 'admin.harvest-sales.list' : 'admin.harvest-sales.index', [
            'month' => $month,
            'sales' => $this->query($request->user())->whereBetween('sale_date', [$start->toDateString(), $start->copy()->endOfMonth()->endOfDay()])->latest('sale_date')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function shippingLog(Request $request): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $filters = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);

        return view('admin.shipping-log', ['logs' => HarvestShippingLog::with(['sale.harvest.worker', 'sale.harvest.plot'])
            ->whereHas('sale', fn (Builder $query) => $query->visibleTo($request->user()))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('recorded_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('recorded_at', '<=', $date))
            ->orderByDesc('recorded_at')->orderByDesc('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function shippingInvoice(Request $request, int $log): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = HarvestShippingLog::with(['sale.harvest.worker', 'sale.harvest.plot'])
            ->whereHas('sale', fn (Builder $query) => $query->visibleTo($request->user()))
            ->findOrFail($log);

        return view('admin.shipping-invoice', [
            'log' => $item,
            'isCurrentShipment' => $item->action === 'shipped' && $item->sale->shipped_at !== null
                && $item->id === (int) $item->sale->shippingLogs()->max('id'),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'create']);

        Gate::authorize('menu-access', ['integrated_harvests', 'create']);

        return to_route('integrated-harvests.create');
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'create']);

        throw ValidationException::withMessages(['sale' => 'Input penjualan skema lama sudah ditutup. Gunakan Transaksi Panen Terpadu agar cicilan dan slip diproses bersama.']);
    }

    public function edit(Request $request, int $sale): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'update']);

        return $this->form($request, $this->query($request->user())->findOrFail($sale));
    }

    public function update(Request $request, int $sale): JsonResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'update']);

        return $this->save($request, $this->query($request->user())->findOrFail($sale));
    }

    public function show(Request $request, int $sale): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = $this->query($request->user())->findOrFail($sale);

        return view($request->ajax() ? 'admin.harvest-sales.payment-list' : 'admin.harvest-sales.show', [
            'sale' => $item,
            'payments' => $request->user()->can('menu-access', ['sale_payments', 'read']) ? $item->payments()->orderBy('paid_on')->orderBy('id')->get() : collect(),
        ]);
    }

    public function invoice(Request $request, int $sale): View
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = $this->query($request->user())->findOrFail($sale);

        return view('admin.harvest-sales.invoice', ['sale' => $item,
            'payments' => $request->user()->can('menu-access', ['sale_payments', 'read']) ? $item->payments()->orderBy('paid_on')->orderBy('id')->get() : collect()]);
    }

    public function attachment(Request $request, int $sale): StreamedResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'read']);
        $item = $this->query($request->user())->findOrFail($sale);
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

    public function destroy(Request $request, int $sale): JsonResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'delete']);
        $item = $this->query($request->user())->findOrFail($sale);
        DB::transaction(function () use ($request, $item): void {
            Harvest::lockForUpdate()->findOrFail($item->harvest_id);
            $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
            if ($item->shipped_at) {
                throw ValidationException::withMessages(['sale' => 'Batalkan status pengiriman terlebih dahulu sebelum menghapus penjualan.']);
            }
            if ($item->payments()->exists()) {
                throw ValidationException::withMessages(['sale' => 'Penjualan sudah memiliki pembayaran. Koreksi pembayaran terlebih dahulu sebelum menghapus penjualan.']);
            }
            if ($item->shippingLogs()->exists()) {
                throw ValidationException::withMessages(['sale' => 'Penjualan memiliki riwayat pengiriman dan tidak dapat dihapus.']);
            }
            if ($item->slips()->exists()) {
                throw ValidationException::withMessages(['sale' => 'Penjualan memiliki riwayat slip dan tidak dapat dihapus.']);
            }
            $item->delete();
        });

        return response()->json(['message' => 'Penjualan berhasil dihapus. Stok panen dikembalikan.']);
    }

    public function shipping(Request $request, int $sale): JsonResponse
    {
        Gate::authorize('menu-access', ['harvest_sales', 'update']);
        $data = $request->validate(['is_shipped' => 'required|boolean']);
        DB::transaction(function () use ($request, $sale, $data): void {
            $item = $this->query($request->user())->lockForUpdate()->findOrFail($sale);
            if ((bool) $item->shipped_at === (bool) $data['is_shipped']) {
                return;
            }
            if (! $data['is_shipped'] && $item->activeSlip()->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['is_shipped' => 'Batalkan slip aktif sebelum membatalkan pengiriman.']);
            }
            if ($data['is_shipped'] && $item->pickup_date->gt(today())) {
                throw ValidationException::withMessages(['is_shipped' => 'Tanggal pengambilan masih di masa depan. Perbarui tanggal sebelum mengonfirmasi pengiriman.']);
            }
            $item->shipped_at = $data['is_shipped'] ? ($item->shipped_at ?? now()) : null;
            $item->save();
            if ($data['is_shipped']) {
                if (! $item->shippingExpense()->exists()) {
                    $category = TransactionCategory::firstOrCreate(['name' => 'Biaya Kirim Panen'], ['type' => 'expense', 'active' => true]);
                    if ($category->type !== 'expense' || ! $category->active) {
                        throw ValidationException::withMessages(['is_shipped' => 'Aktifkan kategori pengeluaran Biaya Kirim Panen terlebih dahulu.']);
                    }
                    $expense = new FinancialTransaction;
                    $expense->harvest_sale_id = $item->id;
                    $expense->transaction_category_id = $category->id;
                    $expense->transaction_date = $item->shipped_at->toDateString();
                    $expense->amount = HarvestSale::calculateTotal($item->quantity_kg, $item->shippingRate());
                    $expense->description = 'Biaya kirim '.$item->invoice_number.' / '.$item->quantity_kg.' kg x Rp'.$item->shippingRate();
                    $expense->plot_id = $item->harvest->plot_id;
                    $expense->supervisor_id = $item->harvest->supervisor_id;
                    $expense->created_by = $request->user()->id;
                    $expense->save();
                }
            } else {
                $item->shippingExpense()->delete();
            }
            HarvestShippingLog::create([
                'harvest_sale_id' => $item->id, 'action' => $data['is_shipped'] ? 'shipped' : 'cancelled', 'recorded_at' => now(),
                'quantity_kg' => $item->quantity_kg, 'shipping_rate' => $item->shippingRate(),
                'amount' => HarvestSale::calculateTotal($item->quantity_kg, $item->shippingRate()),
                'transporter_name' => $item->transporter_name, 'transporter_phone' => $item->transporter_phone,
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json(['message' => $data['is_shipped'] ? 'Pengiriman dikonfirmasi dan biaya kirim sesuai tarif transaksi dicatat sebagai pengeluaran.' : 'Status pengiriman dan pengeluaran biaya kirim dibatalkan.']);
    }

    private function query(User $user): Builder
    {
        return HarvestSale::visibleTo($user)->with(['harvest.plot', 'harvest.worker', 'harvest.supervisor'])->withSum('payments', 'amount');
    }

    private function harvests(User $user): Builder
    {
        $query = Harvest::with(['plot', 'worker', 'sales']);
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where('supervisor_id', $user->supervisor_id ?? 0);
        }
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->where('worker_id', $user->worker_id ?? 0);
        }

        return $query;
    }

    private function form(Request $request, HarvestSale $item): View
    {
        return view('admin.harvest-sales.modal', ['item' => $item,
            'buyers' => Buyer::with(['prices' => fn ($query) => $query->orderByDesc('effective_on')])->where(fn ($query) => $query->where('active', true)->orWhere('id', $item->buyer_id))->orderBy('name')->get(),
            'harvests' => $this->harvests($request->user())->when($item->exists, fn (Builder $query) => $query->whereKey($item->harvest_id))->latest('harvested_on')->get()
                ->filter(fn (Harvest $harvest) => $harvest->availableHundredths($item->id) > 0)]);
    }

    private function save(Request $request, HarvestSale $item): JsonResponse
    {
        if ($item->exists) {
            $request->merge(['harvest_id' => $item->harvest_id]);
        }
        if (is_string($request->input('unit_price')) && preg_match('/^\d{1,3}(\.\d{3})+$/D', $request->input('unit_price'))) {
            $request->merge(['unit_price' => str_replace('.', '', $request->input('unit_price'))]);
        }
        $data = $request->validate([
            'harvest_id' => 'required|integer|exists:harvests,id', 'buyer_id' => 'nullable|integer|exists:buyers,id', 'buyer_name' => 'nullable|required_without:buyer_id|string|max:255', 'buyer_phone' => 'nullable|string|max:24',
            'sale_date' => 'required|date_format:Y-m-d|before_or_equal:today', 'pickup_date' => 'required|date_format:Y-m-d', 'due_date' => 'nullable|date_format:Y-m-d|after_or_equal:sale_date',
            'quantity_kg' => 'required|numeric|gt:0|max:9999999.99|decimal:0,2', 'unit_price' => 'nullable|integer|min:1|max:999999999', 'notes' => 'nullable|string|max:2000',
            'shipping_rate' => 'sometimes|nullable|integer|min:0|max:999999999',
            'transporter_name' => 'sometimes|nullable|string|max:255',
            'transporter_phone' => ['sometimes', 'nullable', 'string', 'max:24', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/'],
        ], [], ['harvest_id' => 'hasil panen', 'buyer_name' => 'nama pembeli', 'quantity_kg' => 'jumlah pengambilan', 'unit_price' => 'harga per kg', 'pickup_date' => 'tanggal pengambilan', 'sale_date' => 'tanggal penjualan']);
        DB::transaction(function () use ($request, $item, $data): void {
            $harvest = $this->harvests($request->user())->without('sales')->lockForUpdate()->findOrFail($data['harvest_id']);
            if ($item->exists) {
                $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
                if ($item->activeSlip()->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['sale' => 'Batalkan slip aktif sebelum mengoreksi penjualan.']);
                }
                if ($item->shipped_at && (HarvestSale::hundredths((string) $data['quantity_kg']) !== HarvestSale::hundredths($item->quantity_kg) || $data['pickup_date'] !== $item->pickup_date->toDateString())) {
                    throw ValidationException::withMessages(['quantity_kg' => 'Batalkan status pengiriman sebelum mengubah jumlah atau tanggal pengambilan barang.']);
                }
                if ($item->shipped_at && ((array_key_exists('shipping_rate', $data) && (int) ($data['shipping_rate'] ?? HarvestSale::SHIPPING_RATE) !== $item->shippingRate())
                    || (array_key_exists('transporter_name', $data) && $data['transporter_name'] !== $item->transporter_name)
                    || (array_key_exists('transporter_phone', $data) && $data['transporter_phone'] !== $item->transporter_phone))) {
                    throw ValidationException::withMessages(['shipping_rate' => 'Batalkan status pengiriman sebelum mengubah tarif atau data pengangkut.']);
                }
            }
            if (! empty($data['buyer_id'])) {
                $buyer = Buyer::lockForUpdate()->findOrFail($data['buyer_id']);
                if (! $buyer->active && (int) $item->buyer_id !== $buyer->id) {
                    throw ValidationException::withMessages(['buyer_id' => 'Pilih pembeli aktif.']);
                }
                if ((int) $item->buyer_id !== $buyer->id) {
                    $data['buyer_name'] = $buyer->name;
                    $data['buyer_phone'] = $buyer->phone;
                } else {
                    $data['buyer_name'] = $data['buyer_name'] ?? $item->buyer_name;
                }
                $data['unit_price'] = $data['unit_price'] ?? $buyer->priceOn($data['sale_date']);
            }
            if (empty($data['unit_price'])) {
                throw ValidationException::withMessages(['unit_price' => 'Isi harga jual atau catat harga pembeli yang berlaku pada tanggal jual.']);
            }
            $harvest->setRelation('sales', $harvest->sales()->lockForUpdate()->get(['id', 'harvest_id', 'quantity_kg']));
            if (Carbon::parse($data['sale_date'])->lt($harvest->harvested_on) || Carbon::parse($data['pickup_date'])->lt($harvest->harvested_on)) {
                throw ValidationException::withMessages(['sale_date' => 'Penjualan dan pengambilan tidak boleh sebelum tanggal panen.']);
            }
            $usesBuyerWeight = $item->calculation_version === WorkerShareAccounting::VERSION
                && $harvest->harvested_on->toDateString() === $harvest->period_end->toDateString()
                && $harvest->sales->count() === 1;
            if (! $usesBuyerWeight && HarvestSale::hundredths((string) $data['quantity_kg']) > $harvest->availableHundredths($item->id)) {
                throw ValidationException::withMessages(['quantity_kg' => 'Jumlah pengambilan melebihi sisa stok panen.']);
            }
            $total = HarvestSale::calculateTotal((string) $data['quantity_kg'], (int) $data['unit_price']);
            if ($total < 1 || $total > 999999999999) {
                throw ValidationException::withMessages(['unit_price' => 'Total penjualan harus antara Rp1 dan Rp999.999.999.999.']);
            }
            $payments = $item->exists ? $item->payments()->lockForUpdate()->get(['amount', 'paid_on']) : collect();
            if ($total < (int) $payments->sum('amount')) {
                throw ValidationException::withMessages(['unit_price' => 'Total penjualan harus positif dan tidak boleh di bawah pembayaran yang sudah diterima.']);
            }
            if ($payments->contains(fn ($payment) => $payment->paid_on->toDateString() < $data['sale_date'])) {
                throw ValidationException::withMessages(['sale_date' => 'Tanggal penjualan tidak boleh melewati pembayaran yang sudah diterima.']);
            }
            if (! $item->exists) {
                $item->created_by = $request->user()->id;
            }
            if ($usesBuyerWeight) {
                $harvest->weight_kg = $data['quantity_kg'];
                $harvest->save();
            }
            $item->total_amount = $total;
            $item->fill($data)->save();
            if (! $item->invoice_number) {
                $item->invoice_number = 'INV-'.$item->sale_date->format('Ym').'-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT);
                $item->save();
            }
        });

        return response()->json(['message' => 'Penjualan berhasil disimpan.']);
    }
}
