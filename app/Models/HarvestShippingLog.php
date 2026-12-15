<?php

namespace App\Models;

use Database\Factories\HarvestShippingLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['harvest_sale_id', 'action', 'recorded_at', 'quantity_kg', 'shipping_rate', 'amount', 'transporter_name', 'transporter_phone', 'created_by'])]
class HarvestShippingLog extends Model
{
    /** @use HasFactory<HarvestShippingLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['recorded_at' => 'immutable_datetime', 'quantity_kg' => 'decimal:2', 'shipping_rate' => 'integer', 'amount' => 'integer'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(HarvestSale::class, 'harvest_sale_id');
    }
}
