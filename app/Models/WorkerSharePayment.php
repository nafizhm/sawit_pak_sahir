<?php

namespace App\Models;

use Database\Factories\WorkerSharePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['worker_share_slip_id', 'paid_on', 'amount', 'method', 'reference', 'request_token', 'created_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class WorkerSharePayment extends Model
{
    /** @use HasFactory<WorkerSharePaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['paid_on' => 'immutable_date', 'amount' => 'integer', 'cancelled_at' => 'immutable_datetime'];
    }

    public function slip(): BelongsTo
    {
        return $this->belongsTo(WorkerShareSlip::class, 'worker_share_slip_id');
    }
}
