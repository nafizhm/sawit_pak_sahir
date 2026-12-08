<?php

namespace App\Models;

use Database\Factories\HarvestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['assignment_id', 'harvested_on', 'weight_kg', 'bunch_count', 'notes'])]
class Harvest extends Model
{
    /** @use HasFactory<HarvestFactory> */
    use HasFactory;

    public function sales(): HasMany
    {
        return $this->hasMany(HarvestSale::class);
    }

    public function availableHundredths(?int $excludingSale = null): int
    {
        if ($this->relationLoaded('sales')) {
            $sold = $this->sales->filter(fn (HarvestSale $sale) => $sale->id !== $excludingSale)->sum(fn (HarvestSale $sale) => HarvestSale::hundredths($sale->quantity_kg));

            return max(0, HarvestSale::hundredths($this->weight_kg) - $sold);
        }
        $sold = $this->sales()->when($excludingSale, fn ($query) => $query->whereKeyNot($excludingSale))->pluck('quantity_kg')
            ->sum(fn ($quantity) => HarvestSale::hundredths($quantity));

        return max(0, HarvestSale::hundredths($this->weight_kg) - $sold);
    }

    protected function casts(): array
    {
        return ['harvested_on' => 'immutable_date', 'period_end' => 'immutable_date', 'weight_kg' => 'decimal:2', 'bunch_count' => 'integer'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class);
    }
}
