<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccessSettingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['settings_access', 'read']);
        $data = $request->validate(['user_id' => 'nullable|integer|exists:users,id']);

        return view('admin.settings.access', [
            'users' => User::orderBy('name')->get(),
            'account' => isset($data['user_id']) ? User::findOrFail($data['user_id']) : null,
            'menus' => config('access.menus'),
            'actions' => config('access.actions'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('menu-access', ['settings_access', 'update']);
        abort_if($user->is_super_admin || $user->is($request->user()), 403, 'Hak akses pemilik dan akun sendiri tidak dapat diubah.');
        $menus = config('access.menus');
        $rules = ['permissions' => ['sometimes', 'array:'.implode(',', array_keys($menus))]];
        foreach ($menus as $key => $menu) {
            $rules['permissions.'.$key] = ['sometimes', 'array:'.implode(',', $menu['actions'])];
            foreach ($menu['actions'] as $action) {
                $rules['permissions.'.$key.'.'.$action] = 'sometimes|boolean';
            }
        }
        $data = $request->validate($rules);
        $permissions = [];
        foreach ($menus as $key => $menu) {
            foreach ($menu['actions'] as $action) {
                $permissions[$key][$action] = (bool) ($data['permissions'][$key][$action] ?? false);
                if ($permissions[$key][$action] && ! $user->roleAllows($key, $action)) {
                    throw ValidationException::withMessages(['permissions' => 'Izin '.$menu['label'].' tidak tersedia untuk jenis akun '.$user->typeLabel().'.']);
                }
            }
            if (! $permissions[$key]['read'] && in_array(true, $permissions[$key], true)) {
                throw ValidationException::withMessages(['permissions' => 'Centang Lihat sebelum memberikan izin Tambah, Ubah, atau Hapus.']);
            }
        }
        $user->forceFill(['permissions' => $permissions])->save();

        return to_route('settings.access.index', ['user_id' => $user->id])->with('success', 'Hak akses berhasil disimpan.');
    }
}
