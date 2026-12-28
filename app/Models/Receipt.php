<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Plan'; }
    public function changeLogItem(): string { return 'Receipt'; }

    protected $fillable = ['account_id', 'date', 'receipt_total', 'description', 'from_account', 'store_id'];

    protected $casts = ['date' => 'date'];

    // The debit or credit account it was paid from.
    public function fromAccount(): BelongsTo {
        return $this->belongsTo(\App\Models\DebitCreditAccount::class, 'from_account');
    }

    // Where it was bought (if given).
    public function store(): BelongsTo {
        return $this->belongsTo(\App\Models\Store::class);
    }

    // The budgets the receipt is split between.
    public function allocatedTo(): HasMany {
        return $this->hasMany(\App\Models\ReceiptAllocatedTo::class);
    }
}
