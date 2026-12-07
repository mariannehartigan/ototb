<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// An amount on a receipt line, before tax, at a sales tax rate (a percentage; 0 = no tax).
class ReceiptAllocatedToAmount extends Model
{
    protected $fillable = ['receipt_allocated_to_id', 'amount', 'sales_tax_rate'];

    public function receiptAllocatedTo(): BelongsTo {
        return $this->belongsTo(\App\Models\ReceiptAllocatedTo::class);
    }
}
