<?php

namespace App\Models;

use Database\Factories\BuyerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'phone', 'address', 'active', 'notes'])]
class Buyer extends Model
{
    /** @use HasFactory<BuyerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(BuyerPrice::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(HarvestSale::class);
    }

    public function priceOn(string $date): ?int
    {
        $price = $this->prices()->whereDate('effective_on', '<=', $date)->orderByDesc('effective_on')->orderByDesc('id')->value('unit_price');

        return $price === null ? null : (int) $price;
    }
}
