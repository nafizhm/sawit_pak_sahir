<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Buyer;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerShareSlip;
use App\WorkerShareAccounting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class IntegratedHarvestController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('menu-access', ['integrated_harvests', 'create']);
        $assignments = $this->assignments($request->user())->with(['worker', 'plot.estate', 'supervisor'])->orderByDesc('starts_on')->get();

        return view('admin.integrated-harvest', [
            'assignments' => $assignments,
            'harvests' => $this->harvests($request->user())->with(['worker', 'plot.estate', 'sales'])->orderByDesc('harvested_on')->get()->filter(fn (Harvest $harvest) => $harvest->availableHundredths() > 0),
            'buyers' => Buyer::with(['prices' => fn ($query) => $query->orderByDesc('effective_on')])->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function preview(Request $request, WorkerShareAccounting $accounting): JsonResponse
    {
        Gate::authorize('menu-access', ['integrated_harvests', 'create']);
        $data = $this->validated($request, false);
        [$workerId, $unitPrice] = $this->resolve($request->user(), $data);
        $accounting->assertChronology($workerId, $data['sale_date']);

        return response()->json($accounting->preview($workerId, $data['sale_date'], (string) $data['quantity_kg'], $unitPrice, (int) $data['shipping_rate']));
    }

    public function store(Request $request, WorkerShareAccounting $accounting): RedirectResponse
    {
        Gate::authorize('menu-access', ['integrated_harvests', 'create']);
        $data = $this->validated($request, true);
        $duplicate = HarvestSale::where('request_token', $data['request_token'])->first();
        if ($duplicate) {
            abort_unless($duplicate->created_by === $request->user()->id, 409);

            return $this->savedResponse($duplicate->slips()->orderByDesc('id')->firstOrFail(), $request->user());
        }
        $file = $request->file('attachment');
        $path = $file?->store('sale-attachments', 'local');
        if ($file && ! $path) {
            throw ValidationException::withMessages(['attachment' => 'Nota penjualan gagal disimpan.']);
        }
        try {
            $slip = DB::transaction(function () use ($request, $data, $accounting, $path, $file) {
                if (! empty($data['harvest_id'])) {
                    $candidate = $this->harvests($request->user())->findOrFail($data['harvest_id']);
                    Plot::lockForUpdate()->findOrFail($candidate->plot_id);
                    Worker::lockForUpdate()->findOrFail($candidate->worker_id);
                    $harvest = $this->harvests($request->user())->lockForUpdate()->findOrFail($candidate->id);
                } else {
                    $candidate = $this->assignments($request->user())->findOrFail($data['assignment_id']);
                    Plot::lockForUpdate()->findOrFail($candidate->plot_id);
                    $assignment = $this->assignments($request->user())->onDate($data['harvested_on'])->lockForUpdate()->find($candidate->id);
                    if (! $assignment) {
                        throw ValidationException::withMessages(['assignment_id' => 'Penugasan tidak berlaku pada tanggal panen.']);
                    }
                    Worker::lockForUpdate()->findOrFail($assignment->worker_id);
                    $duplicate = HarvestSale::where('request_token', $data['request_token'])->first();
                    if ($duplicate) {
                        abort_unless($duplicate->created_by === $request->user()->id, 409);

                        return $duplicate->slips()->orderByDesc('id')->firstOrFail();
                    }
                    $end = Carbon::parse($data['harvested_on'])->addDays(19)->toDateString();
                    if (Harvest::where('plot_id', $assignment->plot_id)->whereDate('harvested_on', '<=', $end)->whereDate('period_end', '>=', $data['harvested_on'])->exists()) {
                        throw ValidationException::withMessages(['harvested_on' => 'Sudah ada panen pada periode 20 hari ini. Pilih hasil panen yang tersedia.']);
                    }
                    $harvest = new Harvest;
                    $harvest->fill(['assignment_id' => $assignment->id, 'harvested_on' => $data['harvested_on'], 'weight_kg' => $data['quantity_kg'], 'notes' => $data['notes'] ?? null]);
                    $harvest->forceFill(['plot_id' => $assignment->plot_id, 'worker_id' => $assignment->worker_id, 'supervisor_id' => $assignment->supervisor_id, 'period_end' => $end, 'created_by' => $request->user()->id])->save();
                }
                $duplicate = HarvestSale::where('request_token', $data['request_token'])->first();
                if ($duplicate) {
                    abort_unless($duplicate->created_by === $request->user()->id, 409);

                    return $duplicate->slips()->orderByDesc('id')->firstOrFail();
                }
                if ($data['sale_date'] < $harvest->harvested_on->toDateString() || $data['pickup_date'] < $harvest->harvested_on->toDateString()) {
                    throw ValidationException::withMessages(['sale_date' => 'Tanggal jual dan pengambilan tidak boleh mendahului panen.']);
                }
                $harvest->setRelation('sales', $harvest->sales()->lockForUpdate()->get());
                if (HarvestSale::hundredths((string) $data['quantity_kg']) > $harvest->availableHundredths()) {
                    throw ValidationException::withMessages(['quantity_kg' => 'Jumlah jual melebihi sisa panen.']);
                }
                [$workerId, $price, $buyer] = $this->resolve($request->user(), $data);
                if ($workerId !== $harvest->worker_id) {
                    throw ValidationException::withMessages(['harvest_id' => 'Sumber panen berubah. Muat ulang formulir.']);
                }
                $sale = new HarvestSale;
                $sale->fill([
                    'harvest_id' => $harvest->id, 'buyer_id' => $buyer?->id,
                    'buyer_name' => $buyer?->name ?? $data['buyer_name'], 'buyer_phone' => $buyer?->phone ?? ($data['buyer_phone'] ?? null),
                    'sale_date' => $data['sale_date'], 'pickup_date' => $data['pickup_date'], 'quantity_kg' => $data['quantity_kg'], 'unit_price' => $price,
                    'shipping_rate' => $data['shipping_rate'], 'transporter_name' => $data['transporter_name'] ?? null, 'transporter_phone' => $data['transporter_phone'] ?? null, 'notes' => $data['notes'] ?? null,
                ]);
                $sale->forceFill(['total_amount' => HarvestSale::calculateTotal((string) $data['quantity_kg'], $price), 'created_by' => $request->user()->id, 'calculation_version' => WorkerShareAccounting::VERSION, 'request_token' => $data['request_token'], 'attachment_path' => $path, 'attachment_mime' => $file?->getMimeType()])->save();
                $sale->invoice_number = 'INV-'.$sale->sale_date->format('Ym').'-'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT);
                $sale->save();

                return $accounting->issue($sale, $request->user(), $data['request_token'], $data['preview_token']);
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        if ($path && $slip->sale->attachment_path !== $path) {
            Storage::disk('local')->delete($path);
        }

        return $this->savedResponse($slip, $request->user());
    }

    private function savedResponse(WorkerShareSlip $slip, User $user): RedirectResponse
    {
        $response = $user->can('menu-access', ['worker_shares', 'read'])
            ? to_route('worker-shares.show', $slip->id)
            : to_route('integrated-harvests.create');

        return $response->with('success', 'Transaksi dan slip '.$slip->number.' berhasil diproses.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $saving): array
    {
        $rules = [
            'harvest_id' => 'nullable|integer|exists:harvests,id',
            'assignment_id' => 'nullable|required_without:harvest_id|integer|exists:assignments,id',
            'harvested_on' => 'nullable|required_without:harvest_id|date_format:Y-m-d|before_or_equal:today',
            'sale_date' => 'required|date_format:Y-m-d|before_or_equal:today', 'pickup_date' => 'required|date_format:Y-m-d',
            'quantity_kg' => 'required|numeric|gt:0|max:9999999.99|decimal:0,2',
            'buyer_id' => 'nullable|integer|exists:buyers,id', 'buyer_name' => 'nullable|required_without:buyer_id|string|max:255', 'buyer_phone' => 'nullable|string|max:24',
            'unit_price' => 'nullable|integer|min:1|max:999999999', 'shipping_rate' => 'required|integer|min:0|max:999999999',
            'transporter_name' => 'nullable|string|max:255', 'transporter_phone' => ['nullable', 'string', 'max:24', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/'],
            'notes' => 'nullable|string|max:2000',
        ];
        if ($saving) {
            $rules += ['request_token' => 'required|uuid', 'preview_token' => 'required|string|size:64', 'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120'];
        }

        return $request->validate($rules);
    }

    /** @param array<string, mixed> $data
     * @return array{0: int, 1: int, 2: ?Buyer}
     */
    private function resolve(User $user, array $data): array
    {
        if (! empty($data['harvest_id'])) {
            $harvest = $this->harvests($user)->findOrFail($data['harvest_id']);
            $workerId = $harvest->worker_id;
            if ($data['sale_date'] < $harvest->harvested_on->toDateString() || $data['pickup_date'] < $harvest->harvested_on->toDateString()) {
                throw ValidationException::withMessages(['sale_date' => 'Tanggal jual dan pengambilan tidak boleh mendahului panen.']);
            }
            if (HarvestSale::hundredths((string) $data['quantity_kg']) > $harvest->availableHundredths()) {
                throw ValidationException::withMessages(['quantity_kg' => 'Jumlah jual melebihi sisa panen.']);
            }
        } else {
            $assignment = $this->assignments($user)->onDate($data['harvested_on'])->find($data['assignment_id']);
            if (! $assignment || $data['sale_date'] < $data['harvested_on'] || $data['pickup_date'] < $data['harvested_on']) {
                throw ValidationException::withMessages(['assignment_id' => 'Pilih penugasan yang berlaku serta tanggal jual/pengambilan setelah atau pada tanggal panen.']);
            }
            $workerId = $assignment->worker_id;
        }
        $buyer = empty($data['buyer_id']) ? null : Buyer::findOrFail($data['buyer_id']);
        if ($buyer && ! $buyer->active) {
            throw ValidationException::withMessages(['buyer_id' => 'Pilih pembeli aktif.']);
        }
        $price = $data['unit_price'] ?? $buyer?->priceOn($data['sale_date']);
        if (! $price) {
            throw ValidationException::withMessages(['unit_price' => 'Isi harga jual atau sediakan harga acuan pembeli pada tanggal jual.']);
        }

        return [$workerId, (int) $price, $buyer];
    }

    private function assignments(User $user): Builder
    {
        return Assignment::whereHas('worker', fn ($query) => $query->where('active', true))
            ->whereHas('supervisor', fn ($query) => $query->where('active', true))
            ->whereHas('plot', fn ($query) => $query->where('active', true)->whereHas('estate', fn ($query) => $query->where('active', true)))
            ->when(! $user->is_super_admin && $user->user_type === 'pengawas', fn ($query) => $query->where('supervisor_id', $user->supervisor_id ?? 0));
    }

    private function harvests(User $user): Builder
    {
        return Harvest::query()->when(! $user->is_super_admin && $user->user_type === 'pengawas', fn ($query) => $query->where('supervisor_id', $user->supervisor_id ?? 0));
    }
}
