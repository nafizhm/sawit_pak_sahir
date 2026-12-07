<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = Str::lower(config('app.owner_username'));
        $password = config('app.owner_password');

        if (! is_string($password) || $password === '' || ($password === '123' && ! App::environment('local', 'testing'))) {
            throw new RuntimeException('Atur SUPER_ADMIN_PASSWORD sebelum membuat akun pemilik.');
        }

        $owner = User::firstOrNew(['username' => $username]);
        if ($owner->exists && ! $owner->is_super_admin) {
            throw new RuntimeException('Username pemilik sudah digunakan akun lain.');
        }

        if (! $owner->exists) {
            $owner->forceFill([
                'name' => 'Pemilik Lahan',
                'email' => $username.'@pemilik.invalid',
                'password' => $password,
                'is_super_admin' => true,
            ])->save();
        }
    }
}
