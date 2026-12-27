<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\BudgetBalance;

class BudgetBalanceController extends Controller
{
    // A line typed straight into the Plan tab's Balances (not on the Budget
    // tab): a description and an amount.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric'],
        ]);

        $balance = BudgetBalance::create([
            'is_plan_only' => true,
            'description' => trim($validated['description']),
            'amount' => $validated['amount'] ?? 0,
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
        $balance->update(['plan_only_group' => $balance->id]);

        return back();
    }

    // Changing a budget's amount adds a new entry dated today. Earlier entries
    // are kept; the page shows only the most recent one. A line typed into
    // the Plan tab's Balances can be renamed too (all its entries).
    public function update(Request $request, BudgetBalance $budgetbalance)
    {
        abort_unless($budgetbalance->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric'],
            // Only a line typed in here has a name to change.
            'description' => $budgetbalance->is_plan_only ? ['sometimes', 'required', 'string', 'max:255'] : ['prohibited'],
        ]);

        $description = $budgetbalance->description;
        if ($budgetbalance->is_plan_only && isset($validated['description']) && trim($validated['description']) !== $budgetbalance->description) {
            $description = trim($validated['description']);
            BudgetBalance::sameBalance($budgetbalance)->get()->each->update(['description' => $description]);
        }

        if (round((float) $validated['amount'], 2) === round((float) $budgetbalance->amount, 2)) {
            return back();
        }

        BudgetBalance::create([
            'planned_budget_id' => $budgetbalance->planned_budget_id,
            'is_five_week_savings' => $budgetbalance->is_five_week_savings,
            'is_weekly_budget_tally' => $budgetbalance->is_weekly_budget_tally,
            'weekly_budget_id' => $budgetbalance->weekly_budget_id,
            'is_tithe' => $budgetbalance->is_tithe,
            'is_month_surplus' => $budgetbalance->is_month_surplus,
            'is_plan_only' => $budgetbalance->is_plan_only,
            'plan_only_group' => $budgetbalance->plan_only_group,
            'description' => $description,
            'amount' => $validated['amount'],
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);

        return back();
    }

    // Deletes a line typed into the Plan tab's Balances (all its entries).
    // Other balances go with what they belong to.
    public function destroy(BudgetBalance $budgetbalance)
    {
        abort_unless($budgetbalance->account_id === activeAccountId() && $budgetbalance->is_plan_only, 403);

        BudgetBalance::sameBalance($budgetbalance)->get()->each->delete();

        return back();
    }
}
