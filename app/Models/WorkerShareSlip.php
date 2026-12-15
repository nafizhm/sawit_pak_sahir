<?php

namespace App\Models;

use Database\Factories\WorkerShareSlipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['number', 'harvest_sale_id', 'active_sale_id', 'revision', 'worker_id', 'supervisor_id', 'plot_id', 'sale_date', 'calculation_version', 'worker_name', 'plot_name', 'estate_name', 'buyer_name', 'quantity_kg', 'unit_price', 'gross_amount', 'shipping_amount', 'worker_share', 'owner_share', 'fertilizer_deduction', 'cash_advance_deduction', 'net_payable', 'deductions', 'request_token', 'created_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class WorkerShareSlip extends Model
{
    /** @use HasFactory<WorkerShareSlipFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['sale_date' => 'immutable_date', 'cancelled_at' => 'immutable_datetime', 'deductions' => 'array', 'quantity_kg' => 'decimal:2', 'unit_price' => 'integer', 'gross_amount' => 'integer', 'shipping_amount' => 'integer', 'worker_share' => 'integer', 'owner_share' => 'integer', 'fertilizer_deduction' => 'integer', 'cash_advance_deduction' => 'integer', 'net_payable' => 'integer'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(HarvestSale::class, 'harvest_sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(WorkerSharePayment::class);
    }

    public function debtPayments(): HasMany
    {
        return $this->hasMany(WorkerDebtPayment::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->where('worker_id', $user->worker_id ?? 0);
        }
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->where('supervisor_id', $user->supervisor_id ?? 0);
        }

        return $query;
    }

    public function paidAmount(): int
    {
        if (array_key_exists('active_paid', $this->getAttributes())) {
            return (int) $this->active_paid;
        }

        return (int) ($this->relationLoaded('payments') ? $this->payments->whereNull('cancelled_at')->sum('amount') : $this->payments()->whereNull('cancelled_at')->sum('amount'));
    }

    public function balance(): int
    {
        return $this->cancelled_at ? 0 : max(0, $this->net_payable - $this->paidAmount());
    }

    public function status(): string
    {
        return $this->cancelled_at ? 'Dibatalkan' : ($this->balance() === 0 ? 'Lunas' : ($this->paidAmount() > 0 ? 'Dibayar Sebagian' : 'Belum Dibayar'));
    }
}
