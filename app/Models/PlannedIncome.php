<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedIncome extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Income'; }

    protected $fillable = ['description', 'start_date', 'end_date', 'notes', 'debit_credit_account_id', 'account_id'];

    // The account this income is deposited into.
    public function debitCreditAccount(): BelongsTo {
        return $this->belongsTo(\App\Models\DebitCreditAccount::class);
    }

    public function incomes() {
        return $this->hasMany(\App\Models\Income::class);
    }

    public function plannedIncomeDetails(): HasMany {
        return $this->hasMany(\App\Models\PlannedIncomeDetail::class);
    }
    
    public function plannedExpenses(): HasMany {
        return $this->hasMany(\App\Models\PlannedExpense::class);
    }

}
