<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\FarmInput;
use App\Models\FarmInputMovement;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FarmStockController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['farm_stock', 'read']);
        $filters = $request->validate(['farm_input_id' => 'nullable|integer|exists:farm_inputs,id']);
        $query = FarmInputMovement::with(['farmInput', 'worker', 'plot', 'correction', 'debt'])
            ->when($filters['farm_input_id'] ?? null, fn ($query, $id) => $query->where('farm_input_id', $id));
        if (! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas') {
            $query->where(fn ($query) => $query->where('supervisor_id', $request->user()->supervisor_id ?? 0)->orWhereNull('worker_id'));
        }

        return view('admin.farm-stock', [
            'inputs' => FarmInput::withSum('movements', 'quantity')->orderBy('name')->get(),
            'assignments' => $this->assignments($request->user())->with(['plot.estate', 'worker'])->orderByDesc('starts_on')->get(),
            'movements' => $query->orderByDesc('movement_on')->orderByDesc('id')->paginate(20)->withQueryString(),
            'inputId' => $filters['farm_input_id'] ?? null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('menu-access', ['farm_stock', 'create']);
        $data = $request->validate([
            'farm_input_id' => 'required|integer|exists:farm_inputs,id',
            'movement_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'kind' => 'required|in:opening,incoming,usage',
            'quantity' => 'required|numeric|gt:0|max:9999999.99|decimal:0,2',
            'unit_price' => 'required|integer|min:0|max:999999999',
            'assignment_id' => 'nullable|required_if:kind,usage|integer|exists:assignments,id',
            'notes' => 'nullable|string|max:2000', 'request_token' => 'required|uuid',
        ]);
        DB::transaction(function () use ($request, $data): void {
            $input = FarmInput::lockForUpdate()->findOrFail($data['farm_input_id']);
            $duplicate = FarmInputMovement::where('request_token', $data['request_token'])->first();
            if ($duplicate) {
                abort_unless($duplicate->created_by === $request->user()->id && $duplicate->farm_input_id === $input->id, 409);

                return;
            }
            if (! $input->active) {
                throw ValidationException::withMessages(['farm_input_id' => 'Pilih pupuk atau pestisida aktif.']);
            }
            if ($data['kind'] === 'opening' && $input->movements()->exists()) {
                throw ValidationException::withMessages(['kind' => 'Stok awal hanya dapat dicatat sebelum ada pergerakan barang.']);
            }
            $quantity = HarvestSale::hundredths((string) $data['quantity']);
            $assignment = null;
            if ($data['kind'] === 'usage') {
                $candidate = $this->assignments($request->user())->find($data['assignment_id']);
                if ($candidate) {
                    Plot::lockForUpdate()->findOrFail($candidate->plot_id);
                    $assignment = $this->assignments($request->user())->onDate($data['movement_on'])->with(['worker', 'plot.estate'])->lockForUpdate()->find($candidate->id);
                }
                if (! $assignment || ! $assignment->worker->active || ! $assignment->plot->active || ! $assignment->plot->estate->active) {
                    throw ValidationException::withMessages(['assignment_id' => 'Pilih penugasan aktif yang berlaku pada tanggal pemakaian.']);
                }
                if (! $input->canRemove($quantity, $data['movement_on'])) {
                    throw ValidationException::withMessages(['quantity' => 'Jumlah pemakaian melebihi stok tersedia.']);
                }
                $quantity *= -1;
            }
            FarmInputMovement::create([
                'farm_input_id' => $input->id, 'movement_on' => $data['movement_on'], 'kind' => $data['kind'],
                'quantity' => number_format($quantity / 100, 2, '.', ''), 'unit_price' => $data['unit_price'],
                'input_name' => $input->name, 'unit' => $input->unit,
                'plot_id' => $assignment?->plot_id, 'worker_id' => $assignment?->worker_id, 'supervisor_id' => $assignment?->supervisor_id,
                'assignment_id' => $assignment?->id,
                'notes' => $data['notes'] ?? null, 'request_token' => $data['request_token'], 'created_by' => $request->user()->id,
            ]);
        }, 3);

        return to_route('farm-stock.index', ['farm_input_id' => $data['farm_input_id']])->with('success', 'Pergerakan stok berhasil dicatat.');
    }

    public function reverse(Request $request, int $movement): RedirectResponse
    {
        Gate::authorize('menu-access', ['farm_stock', 'update']);
        $data = $request->validate(['notes' => 'required|string|max:2000', 'request_token' => 'required|uuid']);
        DB::transaction(function () use ($request, $movement, $data): void {
            $original = FarmInputMovement::findOrFail($movement);
            $input = FarmInput::lockForUpdate()->findOrFail($original->farm_input_id);
            $original = FarmInputMovement::lockForUpdate()->findOrFail($movement);
            abort_if(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas' && $original->created_by !== $request->user()->id, 403);
            $duplicate = FarmInputMovement::where('request_token', $data['request_token'])->first();
            if ($duplicate) {
                abort_unless($duplicate->correction_of === $original->id && $duplicate->created_by === $request->user()->id, 409);

                return;
            }
            if ($original->correction()->exists()) {
                return;
            }
            if ($original->kind === 'reversal' || $original->debt()->whereNull('cancelled_at')->exists()) {
                throw ValidationException::withMessages(['movement' => 'Batalkan tagihan terkait terlebih dahulu. Pembalik tidak dapat dibalik lagi.']);
            }
            $quantity = HarvestSale::hundredths(ltrim($original->quantity, '-')) * (str_starts_with($original->quantity, '-') ? 1 : -1);
            if ($quantity < 0 && ! $input->canRemove(-$quantity, today()->toDateString())) {
                throw ValidationException::withMessages(['movement' => 'Koreksi menyebabkan stok negatif. Koreksi pemakaian terkait terlebih dahulu.']);
            }
            FarmInputMovement::create([
                'farm_input_id' => $input->id, 'movement_on' => today()->toDateString(), 'kind' => 'reversal',
                'quantity' => number_format($quantity / 100, 2, '.', ''), 'unit_price' => $original->unit_price,
                'input_name' => $original->input_name, 'unit' => $original->unit,
                'plot_id' => $original->plot_id, 'worker_id' => $original->worker_id, 'supervisor_id' => $original->supervisor_id,
                'assignment_id' => $original->assignment_id,
                'correction_of' => $original->id, 'request_token' => $data['request_token'], 'notes' => $data['notes'], 'created_by' => $request->user()->id,
            ]);
        }, 3);

        return back()->with('success', 'Pembalik stok dicatat. Riwayat asli tetap tersimpan.');
    }

    private function assignments(User $user): Builder
    {
        return Assignment::query()->when(! $user->is_super_admin && $user->user_type === 'pengawas', fn ($query) => $query->where('supervisor_id', $user->supervisor_id ?? 0));
    }
}
