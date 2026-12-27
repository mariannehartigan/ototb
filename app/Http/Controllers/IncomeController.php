<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\BudgetBalance;
use App\Models\Expense;
use App\Models\Income;
use App\Models\PlannedBudget;
use App\Models\WeeklyBudget;
use App\Services\MonthSurplusService;

class IncomeController extends Controller
{
    public function store(Request $request)
    {
        //
    }

    public function update(Request $request, income $income)
    {
        abort_unless((int) $income->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($request, $income) {
            $wasReceived = (bool) $income->received;

            $income->update($request->all());

            // Just received: the tithe on it is paid too, and goes into the
            // Tithe balance (the Plan tab's Balances). Unticked again (e.g.
            // ticked by mistake): the tithe is unpaid and comes back out.
            // Its weekly budgets and budget items are paid too, and each goes
            // into its balance on the right (and back out again if unticked).
            // And its Remaining goes into (or comes out of) Month
            // surplus/shortage.
            if (! $wasReceived && $income->received) {
                $this->changeTithe($income, paid: true);
                $this->changeWeeklyBudgets($income, paid: true);
                $this->changeBudgetItems($income, paid: true);
                app(MonthSurplusService::class)->received($income);
            } elseif ($wasReceived && ! $income->received) {
                $this->changeTithe($income, paid: false);
                $this->changeWeeklyBudgets($income, paid: false);
                $this->changeBudgetItems($income, paid: false);
                app(MonthSurplusService::class)->unreceived($income);
            }
        });

        return back();
    }

    // Ticks the income's weekly budgets paid (or unpaid) and adds them to
    // (or takes them off) each weekly budget's running tally: a new entry
    // dated today, like changing a balance by hand. (A weekly budget split
    // between incomes: just this income's share.)
    private function changeWeeklyBudgets(Income $income, bool $paid): void
    {
        $budgets = Expense::where('income_id', $income->id)
            ->where('is_weekly_budget', true)
            ->where('paid', ! $paid)
            ->get();

        if ($budgets->isEmpty()) {
            return;
        }

        Expense::whereIn('id', $budgets->pluck('id'))->update(['paid' => $paid]);

        // A fifth weekly budget (e.g. a 5th Friday) is paid from its 5-Friday
        // savings: out of that balance and into the weekly budget's tally.
        foreach ($budgets->whereNotNull('from_five_week_savings') as $fifth) {
            $amount = round((float) $fifth->from_five_week_savings, 2);
            if (! $amount) {
                continue;
            }
            $this->addToBalance(BudgetBalance::where('account_id', activeAccountId())
                ->where('is_five_week_savings', true)
                ->when($fifth->weekly_budget_id, fn ($query, $id) => $query->where('weekly_budget_id', $id), fn ($query) => $query->whereNull('weekly_budget_id')),
                ['is_five_week_savings' => true, 'weekly_budget_id' => $fifth->weekly_budget_id],
                $paid ? -$amount : $amount);
            $this->addToBalance(BudgetBalance::weeklyBudgetTally(activeAccountId(), $fifth->weekly_budget_id),
                ['is_weekly_budget_tally' => true, 'weekly_budget_id' => $fifth->weekly_budget_id],
                $paid ? $amount : -$amount);
        }

        foreach ($budgets->groupBy(fn ($budget) => $budget->weekly_budget_id ?? '') as $key => $ofOneWeeklyBudget) {
            $weeklyBudgetId = $key === '' ? null : (int) $key;
            $amount = round($ofOneWeeklyBudget->sum(fn ($budget) => (float) $budget->amount), 2);
            if (! $amount) {
                continue;
            }

            $latest = BudgetBalance::latestOf(BudgetBalance::weeklyBudgetTally(activeAccountId(), $weeklyBudgetId)->get());

            BudgetBalance::create([
                'is_weekly_budget_tally' => true,
                'weekly_budget_id' => $weeklyBudgetId,
                'description' => $latest?->description ?? WeeklyBudget::DEFAULT_NAME,
                'amount' => round((float) ($latest?->amount ?? 0) + ($paid ? $amount : -$amount), 2),
                'date' => now()->toDateString(),
                'account_id' => activeAccountId(),
            ]);
        }
    }

    // A new entry (dated today) of a balance, $change more than its latest.
    // $entries: the balance's entries; $kind: what kind of balance it is.
    private function addToBalance($entries, array $kind, float $change): void
    {
        $latest = BudgetBalance::latestOf($entries->get());

        BudgetBalance::create($kind + [
            'description' => $latest?->description ?? (! empty($kind['is_five_week_savings']) ? WeeklyBudget::fiveWeekSavingsName(null) : WeeklyBudget::DEFAULT_NAME),
            'amount' => round((float) ($latest?->amount ?? 0) + $change, 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }

    // Ticks the income's budget items (monthly, quarterly, yearly, one-time)
    // paid (or unpaid) and adds them to (or takes them off) each item's
    // balance: a new entry dated today, like changing a balance by hand.
    private function changeBudgetItems(Income $income, bool $paid): void
    {
        $items = Expense::where('income_id', $income->id)
            ->where('is_weekly_budget', false)
            ->whereNotNull('planned_budget_id')
            ->where('paid', ! $paid)
            ->get();

        if ($items->isEmpty()) {
            return;
        }

        Expense::whereIn('id', $items->pluck('id'))->update(['paid' => $paid]);

        foreach ($items->groupBy('planned_budget_id') as $plannedBudgetId => $ofOneItem) {
            $amount = round($ofOneItem->sum(fn ($item) => (float) $item->amount), 2);
            if (! $amount) {
                continue;
            }

            $latest = BudgetBalance::latestOf(BudgetBalance::where('planned_budget_id', $plannedBudgetId)->get());

            BudgetBalance::create([
                'planned_budget_id' => $plannedBudgetId,
                'description' => $latest?->description ?? PlannedBudget::whereKey($plannedBudgetId)->value('description'),
                'amount' => round((float) ($latest?->amount ?? 0) + ($paid ? $amount : -$amount), 2),
                'date' => now()->toDateString(),
                'account_id' => activeAccountId(),
            ]);
        }
    }

    // Ticks the income's tithe paid (or unpaid) and adds it to (or takes it
    // off) the Tithe balance: a new entry dated today, like changing a
    // balance by hand.
    private function changeTithe(Income $income, bool $paid): void
    {
        $tithes = Expense::where('income_id', $income->id)
            ->where('automatically_generated_tithe', true)
            ->where('paid', ! $paid)
            ->get();

        if ($tithes->isEmpty()) {
            return;
        }

        Expense::whereIn('id', $tithes->pluck('id'))->update(['paid' => $paid]);

        $amount = round($tithes->sum(fn ($tithe) => (float) $tithe->amount), 2);
        if (! $amount) {
            return;
        }

        $latest = BudgetBalance::where('account_id', activeAccountId())
            ->where('is_tithe', true)
            ->get()
            ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
            ->first();

        BudgetBalance::create([
            'is_tithe' => true,
            'description' => 'Tithe',
            'amount' => round((float) ($latest?->amount ?? 0) + ($paid ? $amount : -$amount), 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }
}
