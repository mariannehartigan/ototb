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
                'planned_budget_id' => $expense['planned_budget_id'] ?? null,
                'planned_budget_detail_id' => $expense['planned_budget_detail_id'] ?? null,
                'is_weekly_budget' => $expense['is_weekly_budget'] ?? false,
                'is_five_budget_month_savings' => $expense['is_five_budget_month_savings'] ?? false,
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