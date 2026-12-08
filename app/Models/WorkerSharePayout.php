<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerSharePayout extends Model
{
    protected function casts(): array
    {
        return ['period_month' => 'immutable_date', 'paid_on' => 'immutable_date', 'amount' => 'integer', 'harvest_snapshot' => 'array'];
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
