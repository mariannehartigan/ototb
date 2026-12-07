<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $fillable = ['account_id', 'receipt_total', 'from_account'];

    // The debit or credit account it was paid from.
    public function fromAccount(): BelongsTo {
        return $this->belongsTo(\App\Models\DebitCreditAccount::class, 'from_account');
    }

    // The budgets the receipt is split between.
    public function allocatedTo(): HasMany {
        return $this->hasMany(\App\Models\ReceiptAllocatedTo::class);
    }
}
