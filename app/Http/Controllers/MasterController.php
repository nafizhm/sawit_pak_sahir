<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Estate;
use App\Models\Plot;
use App\Models\Supervisor;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    ];

    private const MODELS = [
        'lahan' => Estate::class,
        'bidang' => Plot::class,
        'pekerja' => Worker::class,
        'pengawas' => Supervisor::class,
        'penugasan' => Assignment::class,
    ];

    private const FIELDS = [
        'lahan' => ['code', 'name', 'location', 'active', 'notes'],
        'bidang' => ['estate_id', 'code', 'name', 'area', 'planting_year', 'active', 'notes'],
        'pekerja' => ['name', 'phone', 'address', 'active', 'notes'],
        'pengawas' => ['name', 'phone', 'active', 'notes'],
        'penugasan' => ['plot_id', 'worker_id', 'starts_on', 'ends_on', 'notes'],
    ];

    private const RELATIONS = [
        'lahan' => [],
        'bidang' => ['estate'],
        'pekerja' => [],
        'pengawas' => [],
        'penugasan' => ['plot.estate', 'worker'],
    ];

    public const FIELD_LABELS = [
        'code' => 'Kode', 'name' => 'Nama', 'location' => 'Lokasi',
        'active' => 'Status', 'notes' => 'Catatan', 'estate_id' => 'Lahan',
        'area' => 'Luas (ha)', 'planting_year' => 'Tahun Tanam',
        'phone' => 'Nomor WhatsApp', 'address' => 'Alamat',
        'plot_id' => 'Bidang', 'worker_id' => 'Pekerja',
        'starts_on' => 'Tanggal Mulai', 'ends_on' => 'Tanggal Selesai',
    ];

    public function index(Request $request, string $master): View
    {
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $query = $this->query($master);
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

        return view('admin.master.index', [
            'master' => $master, 'title' => self::LABELS[$master], 'search' => $search,
            'records' => $query->latest('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function create(string $master): View
    {
        $model = self::MODELS[$master];

        return $this->form($master, new $model);
    }

    public function store(Request $request, string $master): RedirectResponse
    {
        $model = self::MODELS[$master];

        return $this->save($request, $master, new $model);
    }

    public function show(string $master, int $record): View
    {
        $item = $this->query($master)->findOrFail($record);
        $assignments = $master === 'pekerja'
            ? $item->assignments()->with('plot.estate')->latest('starts_on')->paginate(10)
            : null;

        return view('admin.master.show', [
            'master' => $master, 'title' => self::LABELS[$master], 'item' => $item,
            'fields' => self::FIELDS[$master], 'assignments' => $assignments,
        ]);
    }

    public function edit(string $master, int $record): View
    {
        return $this->form($master, $this->query($master)->findOrFail($record));
    }

    public function update(Request $request, string $master, int $record): RedirectResponse
    {
        return $this->save($request, $master, $this->query($master)->findOrFail($record));
    }

    public function end(Request $request, int $record): RedirectResponse
    {
        $data = $request->validate(['ends_on' => 'required|date_format:Y-m-d|before_or_equal:today'], [], self::FIELD_LABELS);
        DB::transaction(function () use ($record, $data) {
            $assignment = Assignment::findOrFail($record);
            Plot::lockForUpdate()->findOrFail($assignment->plot_id);
            $assignment = Assignment::lockForUpdate()->findOrFail($record);
            if ($data['ends_on'] < $assignment->starts_on->toDateString() || ($assignment->ends_on && $data['ends_on'] > $assignment->ends_on->toDateString())) {
                throw ValidationException::withMessages(['ends_on' => 'Tanggal selesai harus berada dalam periode penugasan.']);
            }
            $assignment->update($data);
        }, 3);

        return back()->with('success', 'Penugasan diakhiri.');
    }

    private function query(string $master): Builder
    {
        return self::MODELS[$master]::with(self::RELATIONS[$master]);
    }

    private function form(string $master, Model $item): View
    {
        $options = [];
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
        }

        return view('admin.master.form', [
            'master' => $master, 'title' => self::LABELS[$master], 'item' => $item,
            'fields' => self::FIELDS[$master], 'options' => $options,
        ]);
    }

    private function save(Request $request, string $master, Model $item): RedirectResponse
    {
        if ($master === 'penugasan' && $item->exists) {
            $request->merge($item->only(['plot_id', 'worker_id']));
        }
        $data = $request->validate($this->rules($request, $master, $item), [], self::FIELD_LABELS);

        if ($master === 'penugasan') {
            $this->saveAssignment($item, $data);
        } else {
            $item->fill($data)->save();
        }

        return redirect()->route('master.show', [$master, $item->id])->with('success', 'Data berhasil disimpan.');
    }

    private function rules(Request $request, string $master, Model $item): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'active' => 'required|boolean',
            'notes' => 'nullable|string|max:2000',
            'estate_id' => ['required', 'integer', Rule::exists('estates', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $item->estate_id))],
            'area' => 'required|numeric|gt:0|max:9999999999.99|decimal:0,2',
            'planting_year' => 'required|integer|min:1900|max:'.now()->year,
            'phone' => ['required', 'string', 'max:24', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/'],
            'address' => 'nullable|string|max:255',
            'plot_id' => 'required|integer|exists:plots,id',
            'worker_id' => 'required|integer|exists:workers,id',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
        ];

        if ($master === 'lahan') {
            $rules['code'] = ['required', 'string', 'max:40', Rule::unique('estates')->ignore($item->id)];
        }
        if ($master === 'bidang') {
            $rules['code'] = ['required', 'string', 'max:40', Rule::unique('plots')
                ->where('estate_id', $request->integer('estate_id'))->ignore($item->id)];
        }

        return array_intersect_key($rules, array_flip(self::FIELDS[$master]));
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

            $overlap = Assignment::where('plot_id', $plot->id)
                ->when($item->exists, fn ($query) => $query->whereKeyNot($item->id))
                ->when($data['ends_on'] ?? null, fn ($query, $end) => $query->whereDate('starts_on', '<=', $end))
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $data['starts_on']))
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => 'Bidang ini sudah memiliki penugasan pada rentang tanggal tersebut.']);
            }

            $item->fill($data)->save();
        }, 3);
    }
}
