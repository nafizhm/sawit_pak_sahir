<?php

namespace App\Models;

use Database\Factories\WorkerDebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['worker_id', 'plot_id', 'supervisor_id', 'farm_input_movement_id', 'kind', 'issued_on', 'total_cost', 'principal', 'worker_name', 'description', 'request_token', 'created_by', 'cancelled_at', 'cancelled_by', 'attachment_path', 'attachment_mime'])]
class WorkerDebt extends Model
{
    /** @use HasFactory<WorkerDebtFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['issued_on' => 'immutable_date', 'principal' => 'integer', 'total_cost' => 'integer', 'cancelled_at' => 'immutable_datetime'];
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function financialTransaction(): HasOne
    {
        return $this->hasOne(FinancialTransaction::class);
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(WorkerDebtInstallment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(WorkerDebtPayment::class);
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(FarmInputMovement::class, 'farm_input_movement_id');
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

    public function balance(): int
    {
        $paid = $this->relationLoaded('payments')
            ? $this->payments->whereNull('cancelled_at')->sum('amount')
            : $this->payments()->whereNull('cancelled_at')->sum('amount');

        return $this->cancelled_at ? 0 : max(0, $this->principal - (int) $paid);
    }

    public function status(): string
    {
        if ($this->cancelled_at) {
            return 'Dibatalkan';
        }
        if ($this->balance() === 0) {
            return 'Lunas';
        }

        return $this->kind === 'fertilizer' && today()->startOfMonth()->gt($this->issued_on->startOfMonth()->addMonths(3)) ? 'Tenor selesai, saldo belum lunas' : 'Aktif';
    }

    public function tenorProgress(): int
    {
        return min(4, max(0, (int) $this->issued_on->startOfMonth()->diffInMonths(today()->startOfMonth(), false) + 1));
    }

    /** @return array<int, array{paid: int, remaining: int}> */
    public function installmentBalances(): array
    {
        $paid = $this->payments->whereNull('cancelled_at')->sum('amount');
        $balances = [];
        foreach ($this->installments->sortBy('sequence') as $installment) {
            $allocated = min($installment->amount, $paid);
            $balances[$installment->id] = ['paid' => $allocated, 'remaining' => $installment->amount - $allocated];
            $paid -= $allocated;
        }

        return $balances;
    }
}
