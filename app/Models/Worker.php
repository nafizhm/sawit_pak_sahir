<?php

namespace App\Models;

use Database\Factories\WorkerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'phone', 'address', 'active', 'notes'])]
class Worker extends Model
{
    /** @use HasFactory<WorkerFactory> */
    use HasFactory;

    public function account(): HasOne
    {
        return $this->hasOne(User::class);
    }

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}
