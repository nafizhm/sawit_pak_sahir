<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\BuyerPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BuyerPriceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['buyer_prices', 'read']);
        $data = $request->validate(['buyer_id' => 'nullable|integer|exists:buyers,id', 'on_date' => 'nullable|date_format:Y-m-d']);
        $date = $data['on_date'] ?? today()->toDateString();
        $buyers = Buyer::with(['prices' => fn ($query) => $query->whereDate('effective_on', '<=', $date)->orderByDesc('effective_on')])->orderBy('name')->get();

        return view('admin.buyer-prices', [
            'buyers' => $buyers, 'date' => $date, 'buyerId' => $data['buyer_id'] ?? null,
            'prices' => BuyerPrice::with('buyer')->when($data['buyer_id'] ?? null, fn ($query, $id) => $query->where('buyer_id', $id))
                ->orderByDesc('effective_on')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('menu-access', ['buyer_prices', 'create']);
        $data = $request->validate([
            'buyer_id' => 'required|integer|exists:buyers,id',
            'effective_on' => ['required', 'date_format:Y-m-d', Rule::unique('buyer_prices')->where('buyer_id', $request->integer('buyer_id'))],
            'unit_price' => 'required|integer|min:1|max:999999999',
        ], ['effective_on.unique' => 'Harga pada tanggal ini sudah tercatat. Gunakan tanggal berlaku berikutnya.']);
        DB::transaction(function () use ($data, $request): void {
            $buyer = Buyer::lockForUpdate()->findOrFail($data['buyer_id']);
            if (! $buyer->active) {
                throw ValidationException::withMessages(['buyer_id' => 'Pilih pembeli aktif.']);
            }
            if ($buyer->prices()->whereDate('effective_on', $data['effective_on'])->exists()) {
                throw ValidationException::withMessages(['effective_on' => 'Harga pada tanggal ini sudah tercatat.']);
            }
            BuyerPrice::create($data + ['created_by' => $request->user()->id]);
        }, 3);

        return to_route('buyer-prices.index', ['buyer_id' => $data['buyer_id']])->with('success', 'Harga pembeli berhasil dicatat.');
    }
}
