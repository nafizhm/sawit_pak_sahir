<?php

namespace App\Models;

use Database\Factories\EstateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'location', 'active', 'notes'])]
class Estate extends Model
{
    /** @use HasFactory<EstateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }
}
