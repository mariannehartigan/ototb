<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// One line of a receipt: the budget it goes to, with its amounts.
class ReceiptAllocatedTo extends Model
{
    protected $table = 'receipt_allocated_to';

    protected $fillable = ['receipt_id', 'allocated_to', 'description'];

    public function receipt(): BelongsTo {
        return $this->belongsTo(\App\Models\Receipt::class);
    }

    public function amounts(): HasMany {
        return $this->hasMany(\App\Models\ReceiptAllocatedToAmount::class);
    }
}
