<?php

namespace App\Services;

use App\Models\DebitCreditAccount;
use App\Models\Expense;
use App\Models\Income;

class InsertExpensesIntoDatabaseService
{
    public function insertExpensesIntoDatabase(array $expenses): void
    {
        $depositAccounts = [];

        foreach ($expenses as $expense) {

            // A Tithe made by the plan: taken from the account its income is
            // deposited to (the Income tab's account), unless it says one.
            if (! empty($expense['automatically_generated_tithe'])
                && empty($expense['account_taken_from'])
                && ! empty($expense['income_id'])) {
                $expense['account_taken_from'] = $depositAccounts[$expense['income_id']]
                    ??= $this->depositAccountName((int) $expense['income_id']);
            }

            Expense::create([
                'description' => $expense['description'] ?? null,
                'amount' => $expense['amount'] ?? null,
                'date' => $expense['date'] ?? null,
                'month_year' => $expense['month_year'] ?? null,
                'account_taken_from' => $expense['account_taken_from'] ?? null,
                'manual_or_automatic' => $expense['manual_or_automatic'] ?? null,
                'tithe' => $expense['tithe'] ?? null,
                'automatically_generated_tithe' => $expense['automatically_generated_tithe'] ?? false,
                // A weekly budget line's tithe items' part (a split piece: its share).
                'tithe_part' => empty($expense['tithe_ratio'])
                    ? null
                    : round((float) ($expense['amount'] ?? 0) * $expense['tithe_ratio'], 2),
                'planned_budget_id' => $expense['planned_budget_id'] ?? null,
                'planned_budget_detail_id' => $expense['planned_budget_detail_id'] ?? null,
                'is_weekly_budget' => $expense['is_weekly_budget'] ?? false,
                'from_five_week_savings' => $expense['from_five_week_savings'] ?? null,
                'weekly_budget_id' => $expense['weekly_budget_id'] ?? null,
                'income_id' => $expense['income_id'] ?? null,
                'split_group' => $expense['split_group'] ?? null,
                'planned_expense_id' => $expense['planned_expense_id'] ?? null,
                'account_id' => $expense['account_id'],
                'notes' => $expense['notes'] ?? null,
            ]);
        }
    }

    // The name of the account an income is deposited to (none: null).
    private function depositAccountName(int $incomeId): ?string
    {
        $accountId = Income::whereKey($incomeId)->value('debit_credit_account_id');

        return $accountId
            ? DebitCreditAccount::whereKey($accountId)->where('account_id', activeAccountId())->value('description')
            : null;
    }
}
