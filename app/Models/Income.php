<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Plan'; }
    public function changeLogItem(): string { return trim($this->description . ' (' . \App\Support\ChangeRecorder::date($this->date) . ')'); }
    public function changeLogIgnored(): array { return ['planned_income_id']; }

    protected $fillable = ['date', 'description', 'amount', 'remaining', 'received', 'tithe', 'planned_income_id', 'debit_credit_account_id', 'account_id'];

    protected $casts = [
        'date' => 'date',
        'tithe' => 'boolean',
        // (true/false, so the Plan tab's Rec'd box shows it ticked)
        'received' => 'boolean',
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
