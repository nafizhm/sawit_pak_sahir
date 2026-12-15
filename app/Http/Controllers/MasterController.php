<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Buyer;
use App\Models\Estate;
use App\Models\FarmInput;
use App\Models\FarmInputMovement;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\Worker;
use App\Models\WorkerDebt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterController extends Controller
{
    public const LABELS = [
        'lahan' => 'Lahan',
        'bidang' => 'Bidang',
        'pekerja' => 'Pekerja',
        'pengawas' => 'Pengawas',
        'penugasan' => 'Penugasan Pekerja',
        'pembeli' => 'Pembeli PKS / Agen',
        'pupuk' => 'Pupuk / Pestisida',
    ];

    private const MODELS = [
        'lahan' => Estate::class,
        'bidang' => Plot::class,
        'pekerja' => Worker::class,
        'pengawas' => Supervisor::class,
        'penugasan' => Assignment::class,
        'pembeli' => Buyer::class,
        'pupuk' => FarmInput::class,
    ];

    private const FIELDS = [
        'lahan' => ['name', 'active', 'notes'],
        'bidang' => ['estate_id', 'name', 'area', 'plant_count', 'planting_year', 'active', 'notes'],
        'pekerja' => ['name', 'phone', 'address', 'active', 'notes'],
        'pengawas' => ['name', 'phone', 'active', 'notes'],
        'penugasan' => ['plot_id', 'worker_id', 'supervisor_id', 'starts_on', 'ends_on', 'notes'],
        'pembeli' => ['name', 'type', 'phone', 'address', 'active', 'notes'],
        'pupuk' => ['name', 'type', 'unit', 'reference_price', 'active', 'notes'],
    ];

    private const RELATIONS = [
        'lahan' => [],
        'bidang' => ['estate'],
        'pekerja' => [],
        'pengawas' => [],
        'penugasan' => ['plot.estate', 'worker', 'supervisor'],
        'pembeli' => [],
        'pupuk' => [],
    ];

    public const FIELD_LABELS = [
        'code' => 'Kode', 'name' => 'Nama', 'location' => 'Lokasi',
        'active' => 'Status', 'notes' => 'Catatan', 'estate_id' => 'Lahan',
        'area' => 'Luas (ha)', 'plant_count' => 'Jumlah Pokok', 'planting_year' => 'Tahun Tanam',
        'phone' => 'Nomor WhatsApp', 'address' => 'Alamat',
        'plot_id' => 'Bidang', 'worker_id' => 'Pekerja',
        'supervisor_id' => 'Pengawas',
        'starts_on' => 'Tanggal Mulai', 'ends_on' => 'Tanggal Selesai',
        'type' => 'Jenis', 'unit' => 'Satuan', 'reference_price' => 'Harga Acuan per Satuan (Rp)',
    ];

    public function index(Request $request, string $master): View
    {
        Gate::authorize('menu-access', ['master_'.$master, 'read']);
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'on_date' => 'nullable|date_format:Y-m-d',
            'worker_id' => 'nullable|integer|exists:workers,id',
        ]);
        $search = trim($filters['q'] ?? '');
        $assignmentDate = $filters['on_date'] ?? today()->toDateString();
        $query = $this->query($master);
        if ($master === 'bidang') {
            $query->with(['assignments' => fn (HasMany $query) => $query->onDate($assignmentDate)->with('worker')->orderBy('id')]);
            if (! empty($filters['worker_id'])) {
                $query->whereHas('assignments', fn (Builder $query) => $query->onDate($assignmentDate)->where('worker_id', $filters['worker_id']));
            }
        }
        if ($master === 'penugasan') {
            if (! empty($filters['on_date'])) {
                $query->onDate($assignmentDate);
            }
            if (! empty($filters['worker_id'])) {
                $query->where('worker_id', $filters['worker_id']);
            }
        }
        if ($search !== '') {
            $pattern = '%'.$search.'%';
            if ($master === 'penugasan') {
                $query->where(fn ($query) => $query
                    ->whereHas('worker', fn ($workers) => $workers->where('name', 'like', $pattern))
                    ->orWhereHas('plot', fn ($plots) => $plots->where('name', 'like', $pattern)->orWhere('code', 'like', $pattern)));
            } else {
                $query->whereAny(array_intersect(self::FIELDS[$master], ['name', 'code', 'location', 'phone']), 'like', $pattern);
            }
        }

        return view($request->ajax() ? 'admin.master.table' : 'admin.master.index', [
            'master' => $master, 'title' => self::LABELS[$master], 'search' => $search,
            'records' => $query->latest('id')->get(),
            'filters' => $filters,
            'assignmentDate' => $assignmentDate,
            'workers' => in_array($master, ['bidang', 'penugasan'], true) ? Worker::orderBy('name')->orderBy('id')->get(['id', 'name']) : collect(),
        ]);
    }

    public function create(Request $request, string $master): View
    {
        Gate::authorize('menu-access', ['master_'.$master, 'create']);
        $model = self::MODELS[$master];

        return $this->form($request, $master, new $model);
    }

    public function store(Request $request, string $master): RedirectResponse|JsonResponse
    {
        Gate::authorize('menu-access', ['master_'.$master, 'create']);
        $model = self::MODELS[$master];

        return $this->save($request, $master, new $model);
    }

    public function show(string $master, int $record): View
    {
        Gate::authorize('menu-access', ['master_'.$master, 'read']);
        $item = $this->query($master)->findOrFail($record);
        $assignments = $master === 'pekerja'
            ? $item->assignments()->with('plot.estate')->latest('starts_on')->paginate(10)
            : null;

        return view('admin.master.show', [
            'master' => $master, 'title' => self::LABELS[$master], 'item' => $item,
            'fields' => self::FIELDS[$master], 'assignments' => $assignments,
        ]);
    }

    public function edit(Request $request, string $master, int $record): View
    {
        Gate::authorize('menu-access', ['master_'.$master, 'update']);

        return $this->form($request, $master, $this->query($master)->findOrFail($record));
    }

    public function update(Request $request, string $master, int $record): RedirectResponse|JsonResponse
    {
        Gate::authorize('menu-access', ['master_'.$master, 'update']);

        return $this->save($request, $master, $this->query($master)->findOrFail($record));
    }

    public function end(Request $request, int $record): RedirectResponse
    {
        Gate::authorize('menu-access', ['master_penugasan', 'update']);
        $data = $request->validate(['ends_on' => 'required|date_format:Y-m-d|before_or_equal:today'], [], self::FIELD_LABELS);
        DB::transaction(function () use ($record, $data) {
            $assignment = Assignment::findOrFail($record);
            Plot::lockForUpdate()->findOrFail($assignment->plot_id);
            $assignment = Assignment::lockForUpdate()->findOrFail($record);
            if ($data['ends_on'] < $assignment->starts_on->toDateString() || ($assignment->ends_on && $data['ends_on'] > $assignment->ends_on->toDateString())) {
                throw ValidationException::withMessages(['ends_on' => 'Tanggal selesai harus berada dalam periode penugasan.']);
            }
            if ($assignment->harvests()->whereDate('harvested_on', '>', $data['ends_on'])->exists()) {
                throw ValidationException::withMessages(['ends_on' => 'Tanggal selesai harus tetap mencakup riwayat panen yang sudah dicatat.']);
            }
            if (FarmInputMovement::where('assignment_id', $assignment->id)->where('kind', 'usage')->whereDate('movement_on', '>', $data['ends_on'])->exists()) {
                throw ValidationException::withMessages(['ends_on' => 'Tanggal selesai harus tetap mencakup riwayat pemakaian pupuk yang sudah dicatat.']);
            }
            $assignment->update($data);
        }, 3);

        return back()->with('success', 'Penugasan diakhiri.');
    }

    public function destroy(Request $request, string $master, int $record): JsonResponse|RedirectResponse
    {
        Gate::authorize('menu-access', ['master_'.$master, 'delete']);
        DB::transaction(function () use ($master, $record): void {
            $item = $this->query($master)->findOrFail($record);
            if ($master === 'penugasan') {
                Plot::lockForUpdate()->findOrFail($item->plot_id);
            }
            $item = $this->query($master)->lockForUpdate()->findOrFail($record);
            $isReferenced = match ($master) {
                'lahan' => $item->plots()->exists(),
                'bidang' => $item->assignments()->exists() || $item->expenses()->exists() || FarmInputMovement::where('plot_id', $item->id)->exists() || WorkerDebt::where('plot_id', $item->id)->exists(),
                'pekerja' => $item->assignments()->exists() || $item->account()->exists() || WorkerDebt::where('worker_id', $item->id)->exists() || FarmInputMovement::where('worker_id', $item->id)->exists(),
                'pengawas' => $item->assignments()->exists() || $item->account()->exists() || $item->harvests()->exists() || $item->expenses()->exists() || WorkerDebt::where('supervisor_id', $item->id)->exists() || FarmInputMovement::where('supervisor_id', $item->id)->exists(),
                'penugasan' => $item->harvests()->exists() || FarmInputMovement::where('assignment_id', $item->id)->exists(),
                'pembeli' => $item->prices()->exists() || $item->sales()->exists(),
                'pupuk' => $item->movements()->exists(),
                default => false,
            };
            if ($isReferenced) {
                throw ValidationException::withMessages(['record' => 'Data sudah digunakan dan tidak dapat dihapus. Gunakan status Nonaktif bila tidak diperlukan lagi.']);
            }
            $item->delete();
        }, 3);

        return $request->expectsJson()
            ? response()->json(['message' => 'Data berhasil dihapus.'])
            : to_route('master.index', $master)->with('success', 'Data berhasil dihapus.');
    }

    private function query(string $master): Builder
    {
        return self::MODELS[$master]::with(self::RELATIONS[$master]);
    }

    private function form(Request $request, string $master, Model $item): View
    {
        $options = [];
        if ($master === 'pembeli') {
            $options['type'] = ['pks' => 'PKS', 'agent' => 'Agen'];
        }
        if ($master === 'pupuk') {
            $options['type'] = ['fertilizer' => 'Pupuk', 'pesticide' => 'Pestisida'];
        }
        if ($master === 'bidang') {
            $options['estate_id'] = Estate::where('active', true)->orWhere('id', $item->estate_id)->orderBy('name')->pluck('name', 'id');
        }
        if ($master === 'penugasan') {
            $options['plot_id'] = Plot::with('estate')
                ->where(fn ($plots) => $plots
                    ->where(fn ($active) => $active->where('active', true)->whereHas('estate', fn ($estates) => $estates->where('active', true)))
                    ->orWhere('id', $item->plot_id))
                ->orderBy('name')->get()->mapWithKeys(fn (Plot $plot) => [$plot->id => $plot->estate->name.' / '.$plot->name]);
            $options['worker_id'] = Worker::where('active', true)->orWhere('id', $item->worker_id)->orderBy('name')->pluck('name', 'id');
            $options['supervisor_id'] = Supervisor::where('active', true)->orWhere('id', $item->supervisor_id)->orderBy('name')->pluck('name', 'id');
        }

        return view($request->ajax() ? 'admin.master.modal' : 'admin.master.form', [
            'master' => $master, 'title' => self::LABELS[$master], 'item' => $item,
            'fields' => self::FIELDS[$master], 'options' => $options,
        ]);
    }

    private function save(Request $request, string $master, Model $item): RedirectResponse|JsonResponse
    {
        if ($master === 'penugasan' && $item->exists) {
            $request->merge($item->only(['plot_id', 'worker_id']));
        }
        $labels = $master === 'lahan' ? array_replace(self::FIELD_LABELS, ['name' => 'Nama Lokasi']) : self::FIELD_LABELS;
        $data = $request->validate($this->rules($request, $master, $item), [], $labels);
        if ($master === 'lahan' && ! $item->exists) {
            $data['location'] = $data['name'];
        }
        if (in_array($master, ['lahan', 'bidang'], true) && ! $item->exists && ! isset($data['code'])) {
            $data['code'] = ($master === 'lahan' ? 'LH-' : 'BD-').Str::ulid();
        }

        if ($master === 'penugasan') {
            $this->saveAssignment($item, $data);
        } else {
            DB::transaction(function () use ($item, $data, $master): void {
                if ($master === 'pupuk' && $item->exists) {
                    $item = FarmInput::lockForUpdate()->findOrFail($item->id);
                    if ($item->unit !== $data['unit'] && $item->movements()->exists()) {
                        throw ValidationException::withMessages(['unit' => 'Satuan tidak dapat diubah setelah ada pergerakan stok. Buat barang baru untuk satuan berbeda.']);
                    }
                }
                $item->fill($data)->save();
            });
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Data berhasil disimpan.'])
            : redirect()->route('master.show', [$master, $item->id])->with('success', 'Data berhasil disimpan.');
    }

    private function rules(Request $request, string $master, Model $item): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'active' => 'required|boolean',
            'notes' => 'nullable|string|max:2000',
            'estate_id' => ['required', 'integer', Rule::exists('estates', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $item->estate_id))],
            'area' => 'required|numeric|gt:0|max:9999999999.99|decimal:0,2',
            'plant_count' => 'nullable|integer|min:0|max:10000000',
            'planting_year' => 'required|integer|min:1900|max:'.now()->year,
            'phone' => ['required', 'string', 'max:24', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/'],
            'address' => 'nullable|string|max:255',
            'plot_id' => 'required|integer|exists:plots,id',
            'worker_id' => 'required|integer|exists:workers,id',
            'supervisor_id' => ['nullable', 'integer', Rule::exists('supervisors', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $item->supervisor_id))],
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
            'type' => ['required', Rule::in($master === 'pembeli' ? ['pks', 'agent'] : ['fertilizer', 'pesticide'])],
            'unit' => 'required|string|max:40',
            'reference_price' => 'required|integer|min:0|max:999999999',
        ];

        $rules = array_intersect_key($rules, array_flip(self::FIELDS[$master]));
        if ($master === 'pembeli') {
            $rules['phone'][0] = 'nullable';
        }
        if ($master === 'lahan') {
            $rules['code'] = ['sometimes', 'required', 'string', 'max:40', Rule::unique('estates')->ignore($item->id)];
        }
        if ($master === 'bidang') {
            $rules['code'] = ['sometimes', 'required', 'string', 'max:40', Rule::unique('plots')
                ->where('estate_id', $request->integer('estate_id'))->ignore($item->id)];
        }

        return $rules;
    }

    private function saveAssignment(Assignment $item, array $data): void
    {
        DB::transaction(function () use ($item, $data) {
            $plot = Plot::with('estate')->lockForUpdate()->findOrFail($data['plot_id']);
            $worker = Worker::findOrFail($data['worker_id']);

            if ((! $plot->active || ! $plot->estate->active) && (int) $item->plot_id !== $plot->id) {
                throw ValidationException::withMessages(['plot_id' => 'Pilih bidang dari lahan aktif.']);
            }
            if (! $worker->active && (int) $item->worker_id !== $worker->id) {
                throw ValidationException::withMessages(['worker_id' => 'Pilih pekerja aktif.']);
            }
            if (isset($data['supervisor_id'])) {
                $supervisor = Supervisor::lockForUpdate()->findOrFail($data['supervisor_id']);
                if (! $supervisor->active && (int) $item->supervisor_id !== $supervisor->id) {
                    throw ValidationException::withMessages(['supervisor_id' => 'Pilih pengawas aktif.']);
                }
            }

            $overlap = Assignment::where('plot_id', $plot->id)
                ->when($item->exists, fn ($query) => $query->whereKeyNot($item->id))
                ->when($data['ends_on'] ?? null, fn ($query, $end) => $query->whereDate('starts_on', '<=', $end))
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $data['starts_on']))
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => 'Bidang ini sudah memiliki penugasan pada rentang tanggal tersebut.']);
            }
            if ($item->exists && $item->harvests()->where(function (Builder $query) use ($data): void {
                $query->whereDate('harvested_on', '<', $data['starts_on']);
                if (isset($data['ends_on'])) {
                    $query->orWhereDate('harvested_on', '>', $data['ends_on']);
                }
            })->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Tanggal penugasan harus tetap mencakup riwayat panen yang sudah dicatat.']);
            }
            if ($item->exists && FarmInputMovement::where('assignment_id', $item->id)->where('kind', 'usage')->where(function (Builder $query) use ($data): void {
                $query->whereDate('movement_on', '<', $data['starts_on']);
                if (isset($data['ends_on'])) {
                    $query->orWhereDate('movement_on', '>', $data['ends_on']);
                }
            })->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Tanggal penugasan harus tetap mencakup riwayat pemakaian pupuk yang sudah dicatat.']);
            }

            $item->fill($data)->save();
        }, 3);
    }
}
