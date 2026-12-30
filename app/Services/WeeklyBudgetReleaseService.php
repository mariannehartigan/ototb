<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\BudgetBalance;
use App\Models\Expense;
use App\Models\PlannedBudget;
use App\Models\Setting;
use App\Models\WeeklyBudget;
use App\Models\WeeklyBudgetRelease;
use App\Services\GetExpensesService\GenerateBudgetsService;
use App\Support\ChangeRecorder;

class WeeklyBudgetReleaseService
{
    public function __construct(
        private GenerateBudgetsService $generateBudgetsService,
    ) {}

    // Each budget day that has come (today or before) and isn't done yet: the
    // weekly budget comes off its running tally, each of its items' balances
    // goes up by the item's amount, and (saving for 5-Friday months) the
    // week's savings go into its 5-Friday balance. Done the first time the
    // account is looked at on or after the day (e.g. just after midnight).
    // The first time ever, the budget days already gone by are only marked
    // done (no balances change).
    // Returns what was applied, e.g. ["Weekly Budget January 1st was applied"].
    public function releaseDueBudgets(): array
    {
        return ChangeRecorder::paused(fn () => $this->release());
    }

    private function release(): array
    {
        $applied = [];
        $accountId = activeAccountId();
        $today = now()->toDateString();
        $key = fn ($weeklyBudgetId, $date) => ($weeklyBudgetId ?? '') . '|' . substr((string) $date, 0, 10);

        // The plan's budget days so far, each weekly budget's.
        $lines = Expense::where('account_id', $accountId)
            ->where('is_weekly_budget', true)
            ->whereDate('date', '<=', $today)
            ->orderBy('date')
            ->get(['weekly_budget_id', 'date', 'from_five_week_savings']);

        if ($lines->isEmpty()) {
            return $applied;
        }

        $done = WeeklyBudgetRelease::where('account_id', $accountId)->get()
            ->map(fn ($release) => $key($release->weekly_budget_id, $release->date->toDateString()))
            ->flip();
        $firstTime = $done->isEmpty();

        foreach ($lines->groupBy(fn ($line) => $key($line->weekly_budget_id, $line->date)) as $dayKey => $ofDay) {
            if ($done->has($dayKey)) {
                continue;
            }

            $weeklyBudgetId = $ofDay->first()->weekly_budget_id;
            $date = Carbon::parse(substr((string) $ofDay->first()->date, 0, 10));

            $message = null;
            if (! $firstTime || $date->toDateString() === $today) {
                if ($this->releaseDay($weeklyBudgetId, $date, fifth: $ofDay->whereNotNull('from_five_week_savings')->isNotEmpty())) {
                    $message = $this->budgetName($weeklyBudgetId) . ' ' . $date->format('F jS') . ' was applied';
                    $applied[] = $message;
                }
            }

            // (The message is kept for the top of the Change Log column.)
            WeeklyBudgetRelease::create(['account_id' => $accountId, 'weekly_budget_id' => $weeklyBudgetId, 'date' => $date->toDateString(), 'message' => $message]);
            $done->put($dayKey, true);
        }

        return $applied;
    }

    // e.g. "Weekly Budget" (the first one's name is on the settings).
    private function budgetName(?int $weeklyBudgetId): string
    {
        if ($weeklyBudgetId) {
            return WeeklyBudget::find($weeklyBudgetId)?->displayName() ?? WeeklyBudget::DEFAULT_NAME;
        }

        return Setting::where('account_id', activeAccountId())->value('weekly_budget_name') ?: WeeklyBudget::DEFAULT_NAME;
    }

    // (True if anything moved.)
    private function releaseDay(?int $weeklyBudgetId, Carbon $date, bool $fifth): bool
    {
        // An extra weekly budget deleted since: nothing to move.
        if ($weeklyBudgetId && ! WeeklyBudget::whereKey($weeklyBudgetId)->exists()) {
            return false;
        }

        $items = $this->itemAmounts($weeklyBudgetId, $date);
        $itemsTotal = round(array_sum($items), 2);

        // The week's 5-Friday savings (none from the fifth budget: it's paid
        // from the savings).
        $savings = ! $fifth && $this->generateBudgetsService->savesForFiveOn($weeklyBudgetId, $date)
            ? round($itemsTotal * WeeklyBudget::FIVE_WEEK_SAVINGS_FACTOR, 2)
            : 0;

        if (! $itemsTotal && ! $savings) {
            return false;
        }

        foreach ($items as $plannedBudgetId => $amount) {
            $this->addToBalance(BudgetBalance::where('planned_budget_id', $plannedBudgetId),
                ['planned_budget_id' => $plannedBudgetId], $amount,
                fn () => PlannedBudget::whereKey($plannedBudgetId)->value('description'));
        }

        if ($savings) {
            $this->addToBalance(BudgetBalance::where('account_id', activeAccountId())
                ->where('is_five_week_savings', true)
                ->when($weeklyBudgetId, fn ($query, $id) => $query->where('weekly_budget_id', $id), fn ($query) => $query->whereNull('weekly_budget_id')),
                ['is_five_week_savings' => true, 'weekly_budget_id' => $weeklyBudgetId], $savings,
                fn () => WeeklyBudget::fiveWeekSavingsName($date->englishDayOfWeek));
        }

        $this->addToBalance(BudgetBalance::weeklyBudgetTally(activeAccountId(), $weeklyBudgetId),
            ['is_weekly_budget_tally' => true, 'weekly_budget_id' => $weeklyBudgetId], -round($itemsTotal + $savings, 2),
            fn () => WeeklyBudget::DEFAULT_NAME);

        return true;
    }

    // The weekly budget's items (planned budget id => amount) on $date: the
    // details in effect then, weekly ones, not past their end date.
    private function itemAmounts(?int $weeklyBudgetId, Carbon $date): array
    {
        $amounts = [];

        $plannedBudgets = PlannedBudget::with('plannedBudgetDetails')
            ->where('account_id', activeAccountId())
            ->when($weeklyBudgetId, fn ($query, $id) => $query->where('weekly_budget_id', $id), fn ($query) => $query->whereNull('weekly_budget_id'))
            ->get();

        foreach ($plannedBudgets as $plannedBudget) {
            if ($plannedBudget->end_date && $date->gt(Carbon::parse($plannedBudget->end_date))) {
                continue;
            }

            $detail = $plannedBudget->plannedBudgetDetails
                ->filter(fn ($detail) => ! $detail->first_date_of_change || Carbon::parse($detail->first_date_of_change)->lte($date))
                ->sortByDesc('first_date_of_change')
                ->first();

            if ($detail?->frequency === 'weekly' && (float) $detail->amount) {
                $amounts[$plannedBudget->id] = round((float) $detail->amount, 2);
            }
        }

        return $amounts;
    }

    // A new entry (dated today) of a balance, $change more than its latest.
    private function addToBalance($entries, array $kind, float $change, callable $name): void
    {
        $latest = BudgetBalance::latestOf($entries->get());

        BudgetBalance::create($kind + [
            'description' => $latest?->description ?? $name(),
            'amount' => round((float) ($latest?->amount ?? 0) + $change, 2),
            'date' => now()->toDateString(),
            // (Why, in the balance's history.)
            'source' => 'Weekly budget applied',
            'account_id' => activeAccountId(),
        ]);
    }
}
