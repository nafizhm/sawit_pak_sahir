<?php

namespace App\Http\Controllers;

use App\Models\BuyerPrice;
use App\Models\FarmInputMovement;
use App\Models\FinancialTransaction;
use App\Models\Harvest;
use App\Models\HarvestSale;
use App\Models\HarvestShippingLog;
use App\Models\SalePayment;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtPayment;
use App\Models\WorkerSharePayment;
use App\Models\WorkerSharePayout;
use App\Models\WorkerShareSlip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserSettingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['settings_users', 'read']);
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');

        return view('admin.settings.users', [
            'search' => $search,
            'users' => User::with(['worker', 'supervisor'])->when($search !== '', fn ($query) => $query->whereAny(['name', 'username'], 'like', '%'.$search.'%'))
                ->orderByDesc('is_super_admin')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('menu-access', ['settings_users', 'create']);

        return $this->form($request, new User);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('menu-access', ['settings_users', 'create']);

        return $this->save($request, new User);
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('menu-access', ['settings_users', 'update']);
        abort_if($user->is_super_admin && ! auth()->user()->is_super_admin, 403);

        return $this->form($request, $user);
    }

    public function update(Request $request, User $user): RedirectResponse|JsonResponse
    {
        Gate::authorize('menu-access', ['settings_users', 'update']);
        abort_if($user->is_super_admin && ! $request->user()->is_super_admin, 403);

        return $this->save($request, $user);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('menu-access', ['settings_users', 'delete']);
        abort_if($user->is_super_admin || $user->is($request->user()), 403, 'Akun pemilik dan akun sendiri tidak dapat dihapus.');
        DB::transaction(function () use ($user): void {
            $account = User::lockForUpdate()->findOrFail($user->id);
            $references = [
                BuyerPrice::class => ['created_by'], FarmInputMovement::class => ['created_by'],
                FinancialTransaction::class => ['created_by'], Harvest::class => ['created_by'], HarvestSale::class => ['created_by'],
                HarvestShippingLog::class => ['created_by'], SalePayment::class => ['created_by'],
                WorkerDebt::class => ['created_by', 'cancelled_by'], WorkerDebtPayment::class => ['created_by', 'cancelled_by'],
                WorkerShareSlip::class => ['created_by', 'cancelled_by'], WorkerSharePayment::class => ['created_by', 'cancelled_by'],
                WorkerSharePayout::class => ['confirmed_by'],
            ];
            foreach ($references as $model => $columns) {
                if ($model::where(function (Builder $query) use ($columns, $account): void {
                    foreach ($columns as $column) {
                        $query->orWhere($column, $account->id);
                    }
                })->exists()) {
                    throw ValidationException::withMessages(['user' => 'Akun memiliki riwayat transaksi dan tidak dapat dihapus. Nonaktifkan akun untuk mempertahankan riwayat.']);
                }
            }
            $account->delete();
        }, 3);

        return to_route('settings.users.index')->with('success', 'Pengguna berhasil dihapus. Data pekerja tetap tersimpan.');
    }

    private function form(Request $request, User $user): View
    {
        return view($request->ajax() ? 'admin.settings.user-modal' : 'admin.settings.user-form', [
            'account' => $user,
            'workers' => Worker::whereDoesntHave('account')->orWhere('id', $user->worker_id)->orderBy('name')->get(),
            'supervisors' => Supervisor::whereDoesntHave('account')->orWhere('id', $user->supervisor_id)->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, User $user): RedirectResponse|JsonResponse
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => Str::lower(trim($request->input('username')))]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'user_type' => ['required', Rule::in(array_keys(config('access.types')))],
            'active' => 'required|boolean',
            'worker_id' => [Rule::requiredIf($request->input('user_type') === 'pekerja'), 'nullable', 'integer', Rule::exists('workers', 'id'), Rule::unique('users', 'worker_id')->ignore($user)],
            'supervisor_id' => [Rule::requiredIf($request->input('user_type') === 'pengawas'), 'nullable', 'integer', Rule::exists('supervisors', 'id'), Rule::unique('users', 'supervisor_id')->ignore($user)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [], ['user_type' => 'jenis pengguna', 'worker_id' => 'pekerja', 'password' => 'kata sandi']);

        if ($user->is($request->user()) && (! $data['active'] || $data['user_type'] !== ($user->user_type ?? 'admin'))) {
            throw ValidationException::withMessages(['active' => 'Anda tidak dapat menonaktifkan atau mengubah jenis akun sendiri.']);
        }
        if ($user->is_super_admin && (! $data['active'] || $data['user_type'] !== 'admin')) {
            throw ValidationException::withMessages(['user_type' => 'Akun pemilik harus tetap aktif dengan jenis Admin.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['remember_token'] = Str::random(60);
        }
        $data['worker_id'] = $data['user_type'] === 'pekerja' ? $data['worker_id'] : null;
        $data['supervisor_id'] = $data['user_type'] === 'pengawas' ? $data['supervisor_id'] : null;
        $data['email'] = $data['email'] ?? ($user->email ?? Str::uuid().'@pengguna.invalid');
        if (! $user->exists) {
            $data['permissions'] = ['plantation_analytics' => ['read' => true]];
        }
        $user->forceFill($data)->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengguna berhasil disimpan.',
                'id' => $user->id,
                'row' => view('admin.settings.user-row', ['account' => $user->fresh()->load(['worker', 'supervisor'])])->render(),
            ]);
        }

        return to_route('settings.users.index')->with('success', 'Pengguna berhasil disimpan. Atur izin menu melalui Hak Akses.');
    }
}
