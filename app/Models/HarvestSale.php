<?php

namespace App\Models;

use Database\Factories\HarvestSaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['harvest_id', 'buyer_id', 'buyer_name', 'buyer_phone', 'sale_date', 'pickup_date', 'due_date', 'quantity_kg', 'unit_price', 'shipping_rate', 'transporter_name', 'transporter_phone', 'notes'])]
class HarvestSale extends Model
{
    public const SHIPPING_RATE = 250;

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function shippingLogs(): HasMany
    {
        return $this->hasMany(HarvestShippingLog::class);
    }

    public function shippingRate(): int
    {
        return $this->shipping_rate ?? self::SHIPPING_RATE;
    }

    public function slips(): HasMany
    {
        return $this->hasMany(WorkerShareSlip::class);
    }

    public function activeSlip(): HasOne
    {
        return $this->hasOne(WorkerShareSlip::class, 'active_sale_id');
    }

    public function shippingExpense(): HasOne
    {
        return $this->hasOne(FinancialTransaction::class);
    }

    /** @use HasFactory<HarvestSaleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['sale_date' => 'immutable_date', 'pickup_date' => 'immutable_date', 'due_date' => 'immutable_date', 'shipped_at' => 'immutable_datetime', 'quantity_kg' => 'decimal:2', 'unit_price' => 'integer', 'total_amount' => 'integer', 'shipping_rate' => 'integer'];
    }

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(Harvest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_super_admin && $user->user_type === 'pengawas') {
            $query->whereHas('harvest', fn (Builder $query) => $query->where('supervisor_id', $user->supervisor_id ?? 0));
        }
        if (! $user->is_super_admin && $user->user_type === 'pekerja') {
            $query->whereHas('harvest', fn (Builder $query) => $query->where('worker_id', $user->worker_id ?? 0));
        }

        return $query;
    }

    public static function hundredths(string|int|float $quantity): int
    {
        $parts = explode('.', (string) $quantity);

        return (int) $parts[0] * 100 + (int) str_pad(substr($parts[1] ?? '', 0, 2), 2, '0');
    }

    public static function calculateTotal(string $quantity, int $price): int
    {
        return intdiv(self::hundredths($quantity) * $price + 50, 100);
    }

    public function paidAmount(): int
    {
        if (array_key_exists('payments_sum_amount', $this->getAttributes())) {
            return (int) $this->payments_sum_amount;
        }

        return (int) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));
    }

    public function balance(): int
    {
        return max(0, $this->total_amount - $this->paidAmount());
    }

    public function paymentStatus(): string
    {
        return $this->paidAmount() === 0 ? 'Belum Dibayar' : ($this->balance() > 0 ? 'Dibayar Sebagian' : 'Lunas');
    }
}
