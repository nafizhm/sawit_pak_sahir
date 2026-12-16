<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\Plot;
use App\Models\User;
use App\Support\AttachmentStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class HarvestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['harvests', 'read']);
        if ($request->hasAny(['year', 'month_number'])) {
            $selection = $request->validate(['year' => 'required|integer|min:1900|max:9999', 'month_number' => 'required|integer|between:1,12']);
            $request->merge(['month' => sprintf('%04d-%02d', $selection['year'], $selection['month_number'])]);
        }
        $month = $request->validate(['month' => 'sometimes|required|date_format:Y-m'])['month'] ?? today()->format('Y-m');
        $start = Carbon::parse($month.'-01');
        $query = $this->query($request->user())->whereBetween('harvested_on', [$start->toDateString(), $start->copy()->endOfMonth()->endOfDay()]);

        return view($request->ajax() ? 'admin.harvests.list' : 'admin.harvests.index', [
            'month' => $month,
            'count' => (clone $query)->count(),
            'weight' => (clone $query)->sum('weight_kg'),
            'harvests' => $query->latest('harvested_on')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('menu-access', ['harvests', 'create']);

        return $this->form($request, new Harvest(['harvested_on' => today()->toDateString()]));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('menu-access', ['harvests', 'create']);

        return $this->save($request, new Harvest);
    }

    public function edit(Request $request, int $harvest): View
    {
        Gate::authorize('menu-access', ['harvests', 'update']);

        return $this->form($request, $this->query($request->user())->findOrFail($harvest));
    }

    public function update(Request $request, int $harvest): JsonResponse
    {
        Gate::authorize('menu-access', ['harvests', 'update']);

        return $this->save($request, $this->query($request->user())->findOrFail($harvest));
    }

    public function destroy(Request $request, int $harvest): JsonResponse
    {
        Gate::authorize('menu-access', ['harvests', 'delete']);
        $item = $this->query($request->user())->findOrFail($harvest);
        $path = DB::transaction(function () use ($request, $item): ?string {
            Plot::lockForUpdate()->findOrFail($item->plot_id);
            $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
            if ($item->sales()->exists()) {
                throw ValidationException::withMessages(['harvest' => 'Panen sudah digunakan dalam penjualan dan tidak dapat dihapus.']);
            }
            $path = $item->attachment_path;
            $item->delete();

            return $path;
        });
        if ($path) {
            Storage::disk('attachments')->delete($path);
        }

        return response()->json(['message' => 'Data panen berhasil dihapus.']);
    }

    public function attachment(Request $request, int $harvest): StreamedResponse
    {
        Gate::authorize('menu-access', ['harvests', 'read']);
        $item = $this->query($request->user())->findOrFail($harvest);
        abort_unless($item->attachment_path, 404);
        $disk = AttachmentStorage::readableDisk($item->attachment_path);
        abort_unless($disk->exists($item->attachment_path), 404);
        $mimeType = $disk->mimeType($item->attachment_path) ?: $item->attachment_mime;

        return $disk->response($item->attachment_path, basename($item->attachment_path), [
            'Content-Type' => $mimeType, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function query(User $user): Builder
    {
        $query = Harvest::with(['plot', 'worker', 'supervisor']);
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where('supervisor_id', $user->supervisor_id ?? 0);
        }
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->where('worker_id', $user->worker_id ?? 0);
        }

        return $query;
    }

    private function assignments(User $user): Builder
    {
        $query = Assignment::with(['plot', 'worker', 'supervisor'])->whereHas('supervisor', fn (Builder $query) => $query->where('active', true));
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where('supervisor_id', $user->supervisor_id ?? 0);
        }

        return $query;
    }

    private function form(Request $request, Harvest $item): View
    {
        return view('admin.harvests.modal', [
            'item' => $item,
            'assignments' => $item->exists ? collect([$item->assignment()->with(['plot', 'worker', 'supervisor'])->firstOrFail()]) : $this->assignments($request->user())
                ->whereHas('plot', fn (Builder $query) => $query->where('active', true))
                ->whereHas('worker', fn (Builder $query) => $query->where('active', true))->latest('starts_on')->get(),
        ]);
    }

    private function save(Request $request, Harvest $item): JsonResponse
    {
        if ($item->exists) {
            $request->merge(['assignment_id' => $item->assignment_id]);
        }
        $data = $request->validate([
            'assignment_id' => 'required|integer|exists:assignments,id',
            'harvested_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'weight_kg' => 'required|numeric|gt:0|max:9999999999.99|decimal:0,2',
            'bunch_count' => 'nullable|integer|min:1|max:10000000',
            'notes' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [], ['assignment_id' => 'penugasan', 'harvested_on' => 'tanggal panen', 'weight_kg' => 'berat panen', 'bunch_count' => 'jumlah tandan', 'attachment' => 'lampiran']);
        unset($data['attachment']);
        $file = $request->file('attachment');
        $newPath = null;
        $oldPath = null;
        if ($file) {
            $newPath = $file->store('harvest-attachments', 'attachments');
            if (! $newPath) {
                throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan. Silakan coba lagi.']);
            }
        }
        try {
            DB::transaction(function () use ($request, $item, $data, $file, $newPath, &$oldPath): void {
                $assignment = ($item->exists ? Assignment::query() : $this->assignments($request->user()))->findOrFail($data['assignment_id']);
                $plot = Plot::lockForUpdate()->findOrFail($assignment->plot_id);
                $assignment = Assignment::with(['worker', 'supervisor', 'plot'])->lockForUpdate()->findOrFail($assignment->id);
                if ($item->exists) {
                    $item = $this->query($request->user())->lockForUpdate()->findOrFail($item->id);
                } else {
                    abort_if(! $request->user()->is_super_admin && $request->user()->user_type === 'pengawas' && $assignment->supervisor_id !== $request->user()->supervisor_id, 404);
                    if (! $plot->active || ! $assignment->worker->active || $assignment->supervisor?->active !== true) {
                        throw ValidationException::withMessages(['assignment_id' => 'Pilih penugasan dengan bidang, pekerja, dan pengawas aktif.']);
                    }
                    $item->plot_id = $assignment->plot_id;
                    $item->worker_id = $assignment->worker_id;
                    $item->supervisor_id = $assignment->supervisor_id;
                    $item->created_by = $request->user()->id;
                }
                $date = Carbon::parse($data['harvested_on']);
                if ($date->lt($assignment->starts_on) || ($assignment->ends_on && $date->gt($assignment->ends_on))) {
                    throw ValidationException::withMessages(['harvested_on' => 'Tanggal panen harus berada dalam rentang penugasan pekerja.']);
                }
                $periodEnd = $date->copy()->addDays(19);
                if ($item->exists) {
                    $sales = $item->sales()->lockForUpdate()->get(['quantity_kg', 'sale_date', 'pickup_date']);
                    $sold = $sales->sum(fn ($sale) => HarvestSale::hundredths($sale->quantity_kg));
                    if (HarvestSale::hundredths((string) $data['weight_kg']) < $sold) {
                        throw ValidationException::withMessages(['weight_kg' => 'Berat panen tidak boleh lebih kecil dari jumlah yang sudah dijual.']);
                    }
                    if ($sales->contains(fn ($sale) => $sale->sale_date->lt($date) || $sale->pickup_date->lt($date))) {
                        throw ValidationException::withMessages(['harvested_on' => 'Tanggal panen tidak boleh melewati tanggal penjualan atau pengambilan barang.']);
                    }
                }
                if (Harvest::where('plot_id', $plot->id)->when($item->exists, fn (Builder $query) => $query->whereKeyNot($item->id))
                    ->whereDate('harvested_on', '<=', $periodEnd)->whereDate('period_end', '>=', $date)->exists()) {
                    throw ValidationException::withMessages(['harvested_on' => 'Bidang ini sudah memiliki catatan panen pada periode 20 hari tersebut.']);
                }
                $item->period_end = $periodEnd;
                if ($newPath) {
                    $oldPath = $item->attachment_path;
                    $item->attachment_path = $newPath;
                    $item->attachment_mime = $file->getMimeType();
                }
                $item->fill($data)->save();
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

        return response()->json(['message' => 'Data panen berhasil disimpan.']);
    }
}
