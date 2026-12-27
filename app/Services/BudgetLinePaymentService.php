<?php

namespace App\Services;

use App\Models\BudgetBalance;
use App\Models\PlannedBudget;
use App\Models\WeeklyBudget;
use Illuminate\Support\Collection;

// The Plan tab's budget lines (Tithe, weekly budgets, budget items) going
// into their balances on the right when ticked paid, and back out again when
// unticked: a new entry dated today, like changing a balance by hand. (Ticked
// one by one, or all at once by ticking their income received.)
class BudgetLinePaymentService
{
    // $lines: expenses just ticked $paid (already saved so). Bills and other
    // lines that aren't budgets are left alone.
    public function changed(Collection $lines, bool $paid): void
    {
        $sign = $paid ? 1 : -1;

        // The Tithe.
        $tithe = round($lines->where('automatically_generated_tithe', true)->sum(fn ($line) => (float) $line->amount), 2);
        if ($tithe) {
            $this->addTo(BudgetBalance::where('account_id', activeAccountId())->where('is_tithe', true),
                ['is_tithe' => true], $sign * $tithe, fn () => 'Tithe');
        }

        // Weekly budgets: each one's running tally. (A weekly budget split
        // between incomes: just this share.)
        $weekly = $lines->where('is_weekly_budget', true);

        // A fifth weekly budget (e.g. a 5th Friday) is paid from its 5-Friday
        // savings: out of that balance and into the weekly budget's tally.
        foreach ($weekly->whereNotNull('from_five_week_savings') as $fifth) {
            $amount = round((float) $fifth->from_five_week_savings, 2);
            if (! $amount) {
                continue;
            }
            $this->addTo(BudgetBalance::where('account_id', activeAccountId())
                ->where('is_five_week_savings', true)
                ->when($fifth->weekly_budget_id, fn ($query, $id) => $query->where('weekly_budget_id', $id), fn ($query) => $query->whereNull('weekly_budget_id')),
                ['is_five_week_savings' => true, 'weekly_budget_id' => $fifth->weekly_budget_id],
                -$sign * $amount, fn () => WeeklyBudget::fiveWeekSavingsName(null));
            $this->addTo(BudgetBalance::weeklyBudgetTally(activeAccountId(), $fifth->weekly_budget_id),
                ['is_weekly_budget_tally' => true, 'weekly_budget_id' => $fifth->weekly_budget_id],
                $sign * $amount, fn () => WeeklyBudget::DEFAULT_NAME);
        }

        foreach ($weekly->groupBy(fn ($line) => $line->weekly_budget_id ?? '') as $key => $ofOneWeeklyBudget) {
            $weeklyBudgetId = $key === '' ? null : (int) $key;
            $amount = round($ofOneWeeklyBudget->sum(fn ($line) => (float) $line->amount), 2);
            if ($amount) {
                $this->addTo(BudgetBalance::weeklyBudgetTally(activeAccountId(), $weeklyBudgetId),
                    ['is_weekly_budget_tally' => true, 'weekly_budget_id' => $weeklyBudgetId],
                    $sign * $amount, fn () => WeeklyBudget::DEFAULT_NAME);
            }
        }

        // Budget items (monthly, quarterly, yearly, one-time): each one's
        // balance.
        $items = $lines->where('is_weekly_budget', false)->whereNotNull('planned_budget_id');
        foreach ($items->groupBy('planned_budget_id') as $plannedBudgetId => $ofOneItem) {
            $amount = round($ofOneItem->sum(fn ($line) => (float) $line->amount), 2);
            if ($amount) {
                $this->addTo(BudgetBalance::where('planned_budget_id', $plannedBudgetId),
                    ['planned_budget_id' => $plannedBudgetId], $sign * $amount,
                    fn () => PlannedBudget::whereKey($plannedBudgetId)->value('description'));
            }
        }
    }

    // A new entry (dated today) of a balance, $change more than its latest.
    // $entries: the balance's entries; $kind: what kind of balance it is.
    private function addTo($entries, array $kind, float $change, callable $name): void
    {
        $latest = BudgetBalance::latestOf($entries->get());

        BudgetBalance::create($kind + [
            'description' => $latest?->description ?? $name(),
            'amount' => round((float) ($latest?->amount ?? 0) + $change, 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }
}
