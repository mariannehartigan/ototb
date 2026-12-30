<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DebitCreditAccount extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Accounts'; }

    // Table: debit_credit_accounts. Linked from account_balances, incomes and
    // planned_incomes by their debit_credit_account_id column.
    // (A credit account's statement: due_date, statement_balance,
    // minimum_payment; typed in on the Current tab.)
    protected $fillable = ['description', 'type', 'account_id', 'due_date', 'statement_balance', 'minimum_payment'];

    protected $casts = ['due_date' => 'date'];

    // Every amount change adds an entry.
    public function balances(): HasMany {
        return $this->hasMany(\App\Models\AccountBalance::class, 'debit_credit_account_id');
    }

    // The most recent entry: latest date (no date counts as oldest);
    // on the same date, the one added last.
    public function latestBalance(): ?AccountBalance {
        return $this->balances
            ->sortByDesc(fn ($balance) => sprintf('%s|%012d', $balance->date?->toDateString() ?? '0000-00-00', $balance->id))
            ->first();
    }

    // Expenses reconciled from it (Reconcile Expense's From account).
    public function receipts(): HasMany {
        return $this->hasMany(\App\Models\Receipt::class, 'from_account');
    }

    public function incomes(): HasMany {
        return $this->hasMany(\App\Models\Income::class, 'debit_credit_account_id');
    }

    public function plannedIncomes(): HasMany {
        return $this->hasMany(\App\Models\PlannedIncome::class, 'debit_credit_account_id');
    }
}
