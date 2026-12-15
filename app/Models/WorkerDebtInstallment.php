<?php

namespace App\Models;

use Database\Factories\WorkerDebtInstallmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['worker_debt_id', 'sequence', 'due_month', 'amount'])]
class WorkerDebtInstallment extends Model
{
    /** @use HasFactory<WorkerDebtInstallmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['due_month' => 'immutable_date', 'sequence' => 'integer', 'amount' => 'integer'];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(WorkerDebt::class, 'worker_debt_id');
    }
}
