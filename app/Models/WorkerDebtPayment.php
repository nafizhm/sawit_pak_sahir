<?php

namespace App\Models;

use Database\Factories\WorkerDebtPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['worker_debt_id', 'worker_share_slip_id', 'paid_on', 'amount', 'method', 'notes', 'request_token', 'created_by', 'cancelled_at', 'cancelled_by'])]
class WorkerDebtPayment extends Model
{
    /** @use HasFactory<WorkerDebtPaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['paid_on' => 'immutable_date', 'amount' => 'integer', 'cancelled_at' => 'immutable_datetime'];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(WorkerDebt::class, 'worker_debt_id');
    }
}
