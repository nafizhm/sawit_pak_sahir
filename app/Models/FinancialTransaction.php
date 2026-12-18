<?php

namespace App\Models;

use Database\Factories\FinancialTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['transaction_category_id', 'transaction_date', 'amount', 'description', 'created_by', 'worker_share_payment_id'])]
class FinancialTransaction extends Model
{
    /** @use HasFactory<FinancialTransactionFactory> */
    use HasFactory;

    public function salePayment(): HasOne
    {
        return $this->hasOne(SalePayment::class);
    }

    public function workerSharePayment(): BelongsTo
    {
        return $this->belongsTo(WorkerSharePayment::class);
    }

    public function workerDebt(): BelongsTo
    {
        return $this->belongsTo(WorkerDebt::class);
    }

    public function shippingSale(): BelongsTo
    {
        return $this->belongsTo(HarvestSale::class, 'harvest_sale_id');
    }

    protected function casts(): array
    {
        return ['transaction_date' => 'immutable_date', 'amount' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class, 'transaction_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class);
    }
}
