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
        if (! $this->roleAllows($menu, $action)) {
            return false;
        }
        if (! $this->is_super_admin && $this->user_type === 'pekerja'
            && (in_array($menu, ['farm_stock', 'master_pembeli', 'master_pupuk', 'buyer_prices'], true)
                || (in_array($menu, ['worker_debts', 'worker_shares', 'integrated_harvests'], true) && $action !== 'read'))) {
            return false;
        }
        if (in_array($menu, ['harvests', 'operating_expenses', 'harvest_sales', 'sale_payments', 'farm_stock', 'worker_debts', 'worker_shares', 'integrated_harvests'], true) && $action !== 'read' && ! $this->is_super_admin
            && ($this->user_type === 'pekerja' || ($this->user_type === 'pengawas' && $this->supervisor?->active !== true))) {
            return false;
        }
        if (! $this->canSignIn() || ! in_array($action, config("access.menus.{$menu}.actions", []), true)) {
            return false;
        }

        return $this->is_super_admin || (($this->permissions[$menu][$action] ?? false) === true
            && ($action === 'read' || ($this->permissions[$menu]['read'] ?? false) === true));
    }

    public function roleAllows(string $menu, string $action = 'read'): bool
    {
        if ($this->is_super_admin) {
            return true;
        }
        if ($this->user_type === 'pekerja') {
            return $action === 'read' && in_array($menu, ['dashboard', 'plantation_analytics', 'plantation_reminders', 'whatsapp_sharing', 'harvests', 'harvest_sales', 'sale_payments', 'worker_debts', 'worker_shares'], true);
        }
        if ($this->user_type === 'pengawas' && in_array($menu, ['finance_transactions', 'finance_categories'], true)) {
            return $action === 'read';
        }
        if ($this->user_type === 'pengawas' && in_array($menu, ['settings_users', 'settings_access'], true)) {
            return false;
        }

        return true;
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
