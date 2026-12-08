<?php

namespace App\Models;

use Database\Factories\SalePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['paid_on', 'amount', 'method', 'reference', 'notes'])]
class SalePayment extends Model
{
    /** @use HasFactory<SalePaymentFactory> */
    use HasFactory;

    public const METHODS = ['transfer' => 'Transfer Bank', 'cash' => 'Tunai', 'other' => 'Lainnya'];

    protected function casts(): array
    {
        return ['paid_on' => 'immutable_date', 'amount' => 'integer'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(HarvestSale::class, 'harvest_sale_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'financial_transaction_id');
    }
}
