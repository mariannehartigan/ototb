<?php

namespace App\Services\GetExpensesService;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\WeeklyBudget;
use App\Services\GetIncomesService;

class GenerateBudgetsService {
    
    public function __construct(      
        private GetIncomesService $getIncomesService,
    ) {}

    public function generateBudgetsArray(Carbon $date, array &$expenses): void {

        // Each weekly budget (the first one, on the settings, then any extra
        // ones) gets its own budget days. One with no items with an amount
        // gets none. Monthly, quarterly, yearly and one-time items are added
        // in pushBudgets either way.
        $budgetDatesBySchedule = [];

        foreach ($this->weeklySchedules() as $schedule) {

            if (!$this->hasWeeklyBudgetAmounts($schedule['id'])) {
                continue;
            }

            $previousBudgetsExist = $this->weeklyBudgetExpenses($schedule['id'])
                ->whereDate('month_year', $date->copy()->subMonthNoOverflow()->startOfMonth())
                ->exists();

            if ($previousBudgetsExist) {
                $firstBudgetDate = $this->findFirstBudgetDateExistingAccount($date, $schedule);
            } else {
                $firstBudgetDate = $this->findFirstBudgetDateNewAccount($date, $schedule);
            }

            $numberOfBudgetsInMonth = $this->findNumberOfBudgetsInMonth($date, $schedule);

            $budgetDatesBySchedule[] = [
                'schedule' => $schedule,
                'dates' => $firstBudgetDate
                    ? $this->findBudgetDates($firstBudgetDate, $numberOfBudgetsInMonth, $schedule)
                    : [],
            ];
        }

        $this->pushBudgets($date, $budgetDatesBySchedule, $expenses);

    }

    // The first budget day on or after $date of a weekly budget (null: the
    // first one, on the settings), or null.
    public function nextBudgetDate(Carbon $date, ?int $weeklyBudgetId = null): ?Carbon {
        $schedule = collect($this->weeklySchedules())->firstWhere('id', $weeklyBudgetId);

        return $schedule
            ? $this->findBudgetDates($date->copy()->startOfDay(), 1, $schedule)[0] ?? null
            : null;
    }

    // Whether a weekly budget (null: the first one) saves for 5-Friday months
    // on $date.
    public function savesForFiveOn(?int $weeklyBudgetId, Carbon $date): bool {
        $schedule = collect($this->weeklySchedules())->firstWhere('id', $weeklyBudgetId);

        return $schedule ? ($schedule['savesForFiveOn'])($date) : false;
    }

    /**
     * The account's weekly budgets, each with:
     *  - id: null for the first one (on the settings), else its weekly_budgets id,
     *  - name: what its budgets are called in the plan (e.g. "Weekly Budget"),
     *  - account: the account they're taken from (none picked: the bank
     *    account if there's only one, else "debit"),
     *  - dayOn: for a date, the day of the week the budget is available then,
     *    or null if there's no weekly budget then,
     *  - savesForFiveOn: for a date, whether each budget then also puts some
     *    aside for months with 5 budget days ("Save for 5-Friday months").
     */
    private function weeklySchedules(): array {

        $setting = Setting::with(['settingChanges' => function ($query) {
            $query->orderBy('id');
        }])
            ->where('account_id', activeAccountId())
            ->first();

        $changes = $setting?->settingChanges ?? collect();

        $schedules = [[
            'id' => null,
            'name' => $setting?->weekly_budget_name ?: WeeklyBudget::DEFAULT_NAME,
            'account' => $setting?->weekly_budget_account ?: $this->onlyDebitAccountName() ?: 'debit',
            'dayOn' => function (Carbon $date) use ($changes): ?string {
                $activeChange = $this->settingChangeOn($changes, $date);
                return $activeChange?->use_budget ? $activeChange->budget_day_of_week : null;
            },
            'savesForFiveOn' => fn (Carbon $date): bool =>
                (bool) $this->settingChangeOn($changes, $date)?->save_for_five_budget_months,
        ]];

        $weeklyBudgets = WeeklyBudget::where('account_id', activeAccountId())->orderBy('id')->get();

        foreach ($weeklyBudgets as $weeklyBudget) {
            $schedules[] = [
                'id' => $weeklyBudget->id,
                'name' => $weeklyBudget->displayName(),
                'account' => $weeklyBudget->account_taken_from ?: $this->onlyDebitAccountName() ?: 'debit',
                'dayOn' => fn (Carbon $date): ?string => $weeklyBudget->day_of_week,
                'savesForFiveOn' => fn (Carbon $date): bool => (bool) $weeklyBudget->save_for_five_budget_months,
            ];
        }

        return $schedules;
    }

    // The bank (debit) account's name when the account has just one, or "".
    // (The Budget tab shows the same in a "From account" box with none picked.)
    private function onlyDebitAccountName(): string {
        $debit = \App\Models\DebitCreditAccount::where('account_id', activeAccountId())
            ->where('type', 'debit')
            ->pluck('description');

        return $debit->count() === 1 ? (string) $debit->first() : '';
    }

    // The setting change in effect on $date (changes in id order), or null.
    private function settingChangeOn($changes, Carbon $date) {

        foreach ($changes as $index => $change) {

            $nextChange = $changes->get($index + 1);

            // Check whether this setting has ended.
            if (
                $nextChange?->last_date_before_change &&
                $date->gt(
                    Carbon::parse($nextChange->last_date_before_change)
                )
            ) {
                continue;
            }

            // Check whether this setting has started.
            if (
                $change->first_date_of_change &&
                $date->lt(
                    Carbon::parse($change->first_date_of_change)
                )
            ) {
                continue;
            }

            return $change;
        }

        return null;
    }

    // The plan's budgets for one weekly budget (null: the first one).
    private function weeklyBudgetExpenses(?int $weeklyBudgetId) {
        return Expense::where('account_id', activeAccountId())
            ->where('is_weekly_budget', true)
            ->when(
                $weeklyBudgetId,
                fn ($query) => $query->where('weekly_budget_id', $weeklyBudgetId),
                fn ($query) => $query->whereNull('weekly_budget_id'),
            );
    }

    /** Whether a weekly budget (null: the first one) has any item with an amount above zero. */
    private function hasWeeklyBudgetAmounts(?int $weeklyBudgetId): bool {
        return \App\Models\PlannedBudgetDetail::where('frequency', 'weekly')
            ->where('amount', '>', 0)
            ->whereHas('plannedBudget', fn ($query) => $query
                ->where('account_id', activeAccountId())
                ->where('weekly_budget_id', $weeklyBudgetId))
            ->exists();
    }

    private function findFirstBudgetDateExistingAccount(Carbon $date, array $schedule) {
        $lastBudgetDatePreviousMonth = $this->weeklyBudgetExpenses($schedule['id'])
            ->whereDate('month_year', $date->copy()->subMonthNoOverflow()->startOfMonth())
            ->latest('date')
            ->first()?->date;

        $nextDate = Carbon::parse($lastBudgetDatePreviousMonth)->addDay();
        $budgetDates = $this->findBudgetDates($nextDate, 1, $schedule);
        $firstBudgetDateCurrentMonth = $budgetDates[0] ?? null;

        return $firstBudgetDateCurrentMonth;
    }


    private function findBudgetDates(Carbon $startDate, int $numberOfBudgets, array $schedule): array
        {
            $budgetDates = [];

            $currentDate = $startDate->copy();

            // Search up to 3 months ahead to find four budget dates.
            $endDate = $startDate->copy()->addMonths(3);

            while (
                $currentDate->lte($endDate) &&
                count($budgetDates) < $numberOfBudgets
            ) {
                if ($currentDate->englishDayOfWeek === ($schedule['dayOn'])($currentDate)) {
                    $budgetDates[] = $currentDate->copy();
                }

                $currentDate->addDay();
            }
            return $budgetDates;
        }

private function findFirstBudgetDateNewAccount(Carbon $date, array $schedule): Carbon
{
    $incomes = array_values(array_filter(
        $this->getIncomesService->getIncomes(
            $date,
            useWorstCaseDates: true
        ),
        fn ($income) => in_array(
            $income['frequency'],
            ['weekly', 'biweekly', 'monthly'],
            true
        )
    ));

    $daysInMonth = $date->daysInMonth;
    $incomesByDay = array_fill(1, $daysInMonth, 0);

    // Organize incomes by deposit day.
    foreach ($incomes as $income) {
        $day = Carbon::parse($income['date'])->day;
        $incomesByDay[$day] += (float) $income['amount'];
    }

    $totalIncome = array_sum($incomesByDay);

    // Calculate cumulative income for each day.
    $cumulativeIncome = [];
    $runningTotal = 0;

    for ($day = 1; $day <= $daysInMonth; $day++) {
        $runningTotal += $incomesByDay[$day];
        $cumulativeIncome[$day] = $runningTotal;
    }

    $monthStart = $date->copy()->startOfMonth();
    $monthEnd = $date->copy()->endOfMonth();

    // Get actual budget dates, including dates in the next month.
    $budgetDates = $this->findBudgetDates($monthStart, 10, $schedule);

    // Try each possible starting budget date.
    foreach ($budgetDates as $startIndex => $firstBudgetDate) {

        // We need four budget dates to test the thresholds.
        $fourBudgetDates = array_slice($budgetDates, $startIndex, 4);

        if (count($fourBudgetDates) < 4) {
            break;
        }

        $valid = true;

        foreach ($fourBudgetDates as $index => $budgetDate) {

            // Use only income from the requested month.
            if ($budgetDate->gt($monthEnd)) {
                $dayToCheck = $daysInMonth;
            } else {
                $dayToCheck = $budgetDate->day;
            }

            $incomeReceived = $cumulativeIncome[$dayToCheck];

            // 25%, 50%, 75%, 100%.
            $requiredIncome = $totalIncome * (($index + 1) / 4);

            if ($incomeReceived < $requiredIncome - 0.001) {
                $valid = false;
                break;
            }
        }

        if ($valid) {
            return $firstBudgetDate->copy();
        }
    }

    throw new \RuntimeException('No valid first budget date found.');
}



private function findNumberOfBudgetsInMonth(Carbon $date, array $schedule): int
{
    $numberOfBudgets = 0;

    $currentDate = $date->copy()->startOfMonth();
    $monthEnd = $date->copy()->endOfMonth();

    while ($currentDate->lte($monthEnd)) {

        // Count the date if it matches the budget's weekday then.
        if ($currentDate->englishDayOfWeek === ($schedule['dayOn'])($currentDate)) {
            $numberOfBudgets++;
        }

        $currentDate->addDay();
    }

    return $numberOfBudgets;
}


/* private function pushBudgets(Carbon $date, array $budgetDates, array &$expenses): void {

    $weeklyBudgetAmount = \App\Models\PlannedBudgetDetail::whereHas(
        'plannedBudget',
        function ($query) {
            $query->where('account_id', activeAccountId());
        }
    )
        ->where('frequency', 'weekly')
        ->sum('amount');

    foreach ($budgetDates as $budgetDate) {

        $weeklyBudgets[] = [
            'description' => 'Budget ' . $budgetDate->format('F j'),
            'amount' => $weeklyBudgetAmount,
            'date' => $budgetDate->toDateString(),
            'month_year' => $date->copy()->startOfMonth()->toDateString(),
            'day_due' => $budgetDate->day,
            'manual_or_automatic' => false,
            'account_taken_from' => 'debit',
            'notes' => null,
            'tithe' => false,
            'income_id' => null,
            'is_weekly_budget' => true,
            'account_id' => activeAccountId(),
        ];
    }

    if (collect($weeklyBudgets)->sum('amount') > 0) {
        array_push($expenses, ...$weeklyBudgets);
    }
} */


/* private function pushBudgets(Carbon $date,
    array $budgetDates,
    array &$expenses
): void {

    $monthStart = $date->copy()->startOfMonth();
    $monthEnd = $date->copy()->endOfMonth();

    $plannedBudgets = \App\Models\PlannedBudget::with('plannedBudgetDetails')
        ->where('account_id', activeAccountId())
        ->get();

    // WEEKLY BUDGETS
    // Combine all weekly budgets into one amount for each budget date.
    // If every one this month comes to zero, they are left out.

    $weeklyBudgets = [];

    foreach ($budgetDates as $budgetDate) {

        $weeklyBudgetAmount = 0;

        foreach ($plannedBudgets as $plannedBudget) {

            $detail = $plannedBudget->plannedBudgetDetails
                ->filter(function ($detail) use ($budgetDate) {
                    return (
                        !$detail->first_date_of_change ||
                        Carbon::parse($detail->first_date_of_change)->lte($budgetDate)
                    );
                })
                ->sortByDesc('first_date_of_change')
                ->first();

            if ($detail?->frequency === 'weekly') {
                $weeklyBudgetAmount += (float) $detail->amount;
            }
        }

        $expenses[] = [
            'description' => 'Budget ' . $budgetDate->format('F j'),
            'amount' => $weeklyBudgetAmount,
            'date' => $budgetDate->toDateString(),
            'month_year' => $monthStart->toDateString(),
            'day_due' => $budgetDate->day,
            'manual_or_automatic' => false,
            'account_taken_from' => 'debit',
            'notes' => null,
            'tithe' => false,
            'income_id' => null,
            'is_weekly_budget' => true,
            'account_id' => activeAccountId(),
        ];
    }

    // MONTHLY, QUARTERLY, YEARLY AND ONE-TIME BUDGETS
    // Add each budget individually.

    foreach ($plannedBudgets as $plannedBudget) {

        $currentDate = $monthStart->copy();

        while ($currentDate->lte($monthEnd)) {

            $detail = $plannedBudget->plannedBudgetDetails
                ->filter(function ($detail) use ($currentDate) {
                    return (
                        !$detail->first_date_of_change ||
                        Carbon::parse($detail->first_date_of_change)->lte($currentDate)
                    );
                })
                ->sortByDesc('first_date_of_change')
                ->first();

            if (!$detail) {
                $currentDate->addDay();
                continue;
            }

            $isDue = false;

            switch ($detail->frequency) {

                case 'monthly':
                    $day = min(
                        $detail->day_for_monthly,
                        $currentDate->daysInMonth
                    );

                    $isDue = $currentDate->day === $day;
                    break;

                case 'quarterly':
                case 'yearly':

                    $anchorDate = $detail->date_for_biweekly_quarterly_yearly_onetime;

                    if ($anchorDate) {

                        $anchor = Carbon::parse($anchorDate);

                        $intervalMonths = $detail->frequency === 'quarterly'
                            ? 3
                            : 12;

                        $monthsDifference =
                            ($currentDate->year - $anchor->year) * 12 +
                            ($currentDate->month - $anchor->month);

                        if (
                            $currentDate->gte($anchor) &&
                            $monthsDifference >= 0 &&
                            $monthsDifference % $intervalMonths === 0
                        ) {
                            $expectedDate = $anchor->copy()
                                ->addMonthsNoOverflow($monthsDifference);

                            $isDue = $currentDate->isSameDay($expectedDate);
                        }
                    }
                    break;

                case 'onetime':
                    $anchorDate = $detail->date_for_biweekly_quarterly_yearly_onetime;

                    $isDue = $anchorDate &&
                        $currentDate->isSameDay(Carbon::parse($anchorDate));
                    break;
            }

            if ($isDue) {

                $expenses[] = [
                    'description' => $plannedBudget->description,
                    'amount' => (float) $detail->amount,
                    'date' => $currentDate->toDateString(),
                    'month_year' => $monthStart->toDateString(),
                    'day_due' => $currentDate->day,
                    'manual_or_automatic' => false,
                    'account_taken_from' => $detail->account_taken_from,
                    'notes' => $plannedBudget->notes,
                    'tithe' => false,
                    'income_id' => null,
                    'planned_budget_id' => $plannedBudget->id,
                    'planned_budget_detail_id' => $detail->id,
                    'is_weekly_budget' => false,
                    'account_id' => activeAccountId(),
                ];
            }

            $currentDate->addDay();
        }
    }
} */


private function pushBudgets(
    Carbon $date,
    array $budgetDatesBySchedule,
    array &$expenses
): void {

    $monthStart = $date->copy()->startOfMonth();
    $monthEnd = $date->copy()->endOfMonth();

    $plannedBudgets = \App\Models\PlannedBudget::with('plannedBudgetDetails')
        ->where('account_id', activeAccountId())
        ->get();

    // WEEKLY BUDGETS
    // For each weekly budget, combine its weekly items into one amount for
    // each of its budget dates.

    foreach ($budgetDatesBySchedule as ['schedule' => $schedule, 'dates' => $budgetDates]) {

    foreach ($budgetDates as $budgetNumber => $budgetDate) {

        $weeklyBudgetAmount = 0;
        $sumOfTitheItems = 0;

        foreach ($plannedBudgets as $plannedBudget) {

            // Only this weekly budget's items.
            if ($plannedBudget->weekly_budget_id != $schedule['id']) {
                continue;
            }

            // Past its end date: no more budget.
            if ($plannedBudget->end_date && $budgetDate->gt(Carbon::parse($plannedBudget->end_date))) {
                continue;
            }

            $detail = $plannedBudget->plannedBudgetDetails
                ->filter(function ($detail) use ($budgetDate) {
                    return (
                        !$detail->first_date_of_change ||
                        Carbon::parse($detail->first_date_of_change)->lte($budgetDate)
                    );
                })
                ->sortByDesc('first_date_of_change')
                ->first();

            if ($detail?->frequency === 'weekly') {

                $weeklyBudgetAmount += (float) $detail->amount;

                if ($plannedBudget->tithe) {
                    $sumOfTitheItems += (float) $detail->amount;
                }
            }
        }

        // "Save for 5-Friday months": the month's fifth budget (e.g. a 5th
        // Friday) is paid from the 5-Friday savings, not an income: nothing
        // here, and what the savings pay kept with it. The others put a
        // share of this week's items aside too.
        $fromFiveWeekSavings = null;
        if (($schedule['savesForFiveOn'])($budgetDate)) {
            if ($budgetNumber === 4) {
                $fromFiveWeekSavings = round($weeklyBudgetAmount, 2);
                $weeklyBudgetAmount = 0;
                $sumOfTitheItems = 0;
            } else {
                $weeklyBudgetAmount += round($weeklyBudgetAmount * WeeklyBudget::FIVE_WEEK_SAVINGS_FACTOR, 2);
            }
        }

        $expenses[] = [
            // e.g. "Weekly Budget December 26".
            'description' => $schedule['name'] . ' ' . $budgetDate->format('F j'),
            'amount' => $weeklyBudgetAmount,
            'sum_of_tithe_items' => $sumOfTitheItems,
            // What share of it is tithe items (kept if it's split or partly paid).
            'tithe_ratio' => $weeklyBudgetAmount > 0 ? $sumOfTitheItems / $weeklyBudgetAmount : 0,
            'from_five_week_savings' => $fromFiveWeekSavings,
            'date' => $budgetDate->toDateString(),
            'month_year' => $monthStart->toDateString(),
            'day_due' => $budgetDate->day,
            'manual_or_automatic' => false,
            'account_taken_from' => $schedule['account'],
            'notes' => null,
            'tithe' => false,
            'income_id' => null,
            'is_weekly_budget' => true,
            // (For placing it on the income nearest before it: see InitialExpenseAssignmentService.)
            'budget_frequency' => 'weekly',
            'weekly_budget_id' => $schedule['id'],
            'account_id' => activeAccountId(),
        ];
    }

    }

    // MONTHLY, QUARTERLY, YEARLY AND ONE-TIME BUDGETS
    // Add each budget individually.

    foreach ($plannedBudgets as $plannedBudget) {

        $currentDate = $monthStart->copy();

        while ($currentDate->lte($monthEnd)) {

            $detail = $plannedBudget->plannedBudgetDetails
                ->filter(function ($detail) use ($currentDate) {
                    return (
                        !$detail->first_date_of_change ||
                        Carbon::parse($detail->first_date_of_change)->lte($currentDate)
                    );
                })
                ->sortByDesc('first_date_of_change')
                ->first();

            // No details yet, or past its end date: nothing due.
            if (!$detail || ($plannedBudget->end_date && $currentDate->gt(Carbon::parse($plannedBudget->end_date)))) {
                $currentDate->addDay();
                continue;
            }

            $isDue = false;

            switch ($detail->frequency) {

                case 'monthly':

                    $day = min(
                        $detail->day_for_monthly,
                        $currentDate->daysInMonth
                    );

                    $isDue = $currentDate->day === $day;
                    break;

                case 'quarterly':
                case 'yearly':

                    $anchorDate = $detail->date_for_biweekly_quarterly_yearly_onetime;

                    if ($anchorDate) {

                        $anchor = Carbon::parse($anchorDate);

                        $intervalMonths = $detail->frequency === 'quarterly'
                            ? 3
                            : 12;

                        $monthsDifference =
                            ($currentDate->year - $anchor->year) * 12 +
                            ($currentDate->month - $anchor->month);

                        if (
                            $currentDate->gte($anchor) &&
                            $monthsDifference >= 0 &&
                            $monthsDifference % $intervalMonths === 0
                        ) {
                            $expectedDate = $anchor->copy()
                                ->addMonthsNoOverflow($monthsDifference);

                            $isDue = $currentDate->isSameDay($expectedDate);
                        }
                    }

                    break;

                case 'onetime':

                    $anchorDate = $detail->date_for_biweekly_quarterly_yearly_onetime;

                    $isDue = $anchorDate &&
                        $currentDate->isSameDay(Carbon::parse($anchorDate));

                    break;
            }

            if ($isDue) {

                $expenses[] = [
                    'description' => $plannedBudget->description,
                    'amount' => (float) $detail->amount,
                    'sum_of_tithe_items' => $plannedBudget->tithe
                        ? (float) $detail->amount
                        : 0,
                    'date' => $currentDate->toDateString(),
                    'month_year' => $monthStart->toDateString(),
                    'day_due' => $currentDate->day,
                    'manual_or_automatic' => false,
                    'account_taken_from' => $detail->account_taken_from,
                    'notes' => $plannedBudget->notes,
                    'tithe' => (bool) $plannedBudget->tithe,
                    'income_id' => null,
                    'planned_budget_id' => $plannedBudget->id,
                    'planned_budget_detail_id' => $detail->id,
                    'budget_frequency' => $detail->frequency,
                    'is_weekly_budget' => false,
                    'account_id' => activeAccountId(),
                ];
            }

            $currentDate->addDay();
        }
    }
}


}