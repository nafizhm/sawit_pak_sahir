<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class);
    }

    public function canSignIn(): bool
    {
        return $this->active && ($this->is_super_admin || array_key_exists($this->user_type ?? '', config('access.types')))
            && ($this->user_type !== 'pekerja' || $this->worker?->active === true);
    }

    public function hasMenuAccess(string $menu, string $action = 'read'): bool
    {
        if (in_array($menu, ['harvests', 'operating_expenses', 'harvest_sales', 'sale_payments'], true) && $action !== 'read' && ! $this->is_super_admin
            && ($this->user_type === 'pekerja' || ($this->user_type === 'pengawas' && $this->supervisor?->active !== true))) {
            return false;
        }
        if (! $this->canSignIn() || ! in_array($action, config("access.menus.{$menu}.actions", []), true)) {
            return false;
        }

        return $this->is_super_admin || (($this->permissions[$menu][$action] ?? false) === true
            && ($action === 'read' || ($this->permissions[$menu]['read'] ?? false) === true));
    }

    public function typeLabel(): string
    {
        return $this->is_super_admin ? 'Pemilik' : config('access.types.'.$this->user_type, 'Belum ditentukan');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'active' => 'boolean',
            'permissions' => 'array',
            'password' => 'hashed',
        ];
    }
}
