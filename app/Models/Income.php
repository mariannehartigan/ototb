<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    protected $fillable = ['date', 'description', 'amount', 'remaining', 'received', 'tithe', 'planned_income_id', 'debit_credit_account_id', 'account_id'];

    protected $casts = [
        'date' => 'date',
        'tithe' => 'boolean',
    ];

    public function plannedIncome() {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }

    // The account this income is deposited into.
    public function debitCreditAccount(): BelongsTo {
        return $this->belongsTo(\App\Models\DebitCreditAccount::class);
    }

    public function expenses(): HasMany {
        return $this->hasMany(\App\Models\Expense::class);
    } 

}
