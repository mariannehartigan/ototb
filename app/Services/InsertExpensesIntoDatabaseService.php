<?php

namespace App\Services;

use App\Models\Expense;

class InsertExpensesIntoDatabaseService
{
    public function insertExpensesIntoDatabase(array $expenses): void
    {
        foreach ($expenses as $expense) {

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
}