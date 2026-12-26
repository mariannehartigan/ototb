<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\BudgetBalance;

class BudgetBalanceController extends Controller
{
    // Changing a budget's amount adds a new entry dated today. Earlier entries
    // are kept; the page shows only the most recent one.
    public function update(Request $request, BudgetBalance $budgetbalance)
    {
        abort_unless($budgetbalance->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric'],
        ]);

        if (round((float) $validated['amount'], 2) === round((float) $budgetbalance->amount, 2)) {
            return back();
        }

        BudgetBalance::create([
            'planned_budget_id' => $budgetbalance->planned_budget_id,
            'is_five_week_savings' => $budgetbalance->is_five_week_savings,
            'weekly_budget_id' => $budgetbalance->weekly_budget_id,
            'is_tithe' => $budgetbalance->is_tithe,
            'description' => $budgetbalance->description,
            'amount' => $validated['amount'],
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);

        return back();
    }
}
