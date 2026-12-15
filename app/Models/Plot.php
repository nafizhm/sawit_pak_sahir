<?php

namespace App\Models;

use Database\Factories\PlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['estate_id', 'code', 'name', 'area', 'plant_count', 'planting_year', 'active', 'notes'])]
class Plot extends Model
{
    /** @use HasFactory<PlotFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['active' => 'boolean', 'area' => 'decimal:2', 'plant_count' => 'integer', 'planting_year' => 'integer'];
    }

    public function estate(): BelongsTo
    {
        return $this->belongsTo(Estate::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }
}
