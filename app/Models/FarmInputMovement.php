<?php

namespace App\Models;

use Database\Factories\FarmInputMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['farm_input_id', 'movement_on', 'kind', 'quantity', 'unit_price', 'input_name', 'unit', 'plot_id', 'assignment_id', 'worker_id', 'supervisor_id', 'correction_of', 'request_token', 'notes', 'created_by'])]
class FarmInputMovement extends Model
{
    /** @use HasFactory<FarmInputMovementFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['movement_on' => 'immutable_date', 'quantity' => 'decimal:2', 'unit_price' => 'integer'];
    }

    public function farmInput(): BelongsTo
    {
        return $this->belongsTo(FarmInput::class);
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function correction(): HasOne
    {
        return $this->hasOne(FarmInputMovement::class, 'correction_of');
    }

    public function debt(): HasOne
    {
        return $this->hasOne(WorkerDebt::class);
    }

    public function totalCost(): int
    {
        return HarvestSale::calculateTotal(ltrim($this->quantity, '-'), $this->unit_price);
    }
}
