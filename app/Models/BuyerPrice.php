<?php

namespace App\Models;

use Database\Factories\BuyerPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['buyer_id', 'effective_on', 'unit_price', 'created_by'])]
class BuyerPrice extends Model
{
    /** @use HasFactory<BuyerPriceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['effective_on' => 'immutable_date', 'unit_price' => 'integer'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }
}
