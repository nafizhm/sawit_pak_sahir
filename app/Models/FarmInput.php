<?php

namespace App\Models;

use Database\Factories\FarmInputFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'unit', 'reference_price', 'active', 'notes'])]
class FarmInput extends Model
{
    /** @use HasFactory<FarmInputFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['active' => 'boolean', 'reference_price' => 'integer'];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FarmInputMovement::class);
    }

    public function stockHundredths(): int
    {
        return HarvestSale::hundredths((string) $this->movements()->sum('quantity'));
    }

    public function canRemove(int $quantity, string $date): bool
    {
        $balance = HarvestSale::hundredths((string) $this->movements()->whereDate('movement_on', '<=', $date)->sum('quantity')) - $quantity;
        if ($balance < 0) {
            return false;
        }
        $future = $this->movements()->whereDate('movement_on', '>', $date)->orderBy('movement_on')->orderBy('id')->get();
        foreach ($future as $movement) {
            $amount = HarvestSale::hundredths(ltrim($movement->quantity, '-'));
            $balance += str_starts_with($movement->quantity, '-') ? -$amount : $amount;
            if ($balance < 0) {
                return false;
            }
        }

        return true;
    }
}
