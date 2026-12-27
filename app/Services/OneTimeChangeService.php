<?php

namespace App\Services;

use App\Models\PlannedExpenseDetail;
use App\Models\PlannedIncomeDetail;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\Expense;
use App\Services\GetExpensesService\GenerateBudgetsService;
use App\Support\ChangeRecorder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

// A one-time change to a bill or income (one_time on its details row) applies
// to the first bill or pay on or after its takes-effect date only. After that
// the bill or income goes back to how it was: a "revert" row, a copy of the
// details from before the change, starts the day after that bill or pay.
//
// refresh*() works the reverts out again from the one-time changes, so call it
// after any of a bill's or income's details are added, changed or deleted.
// Reverts that have already started are left alone.
class OneTimeChangeService
{
    public function __construct(
        private GenerateBudgetsService $generateBudgetsService,
    ) {}

    public function refreshBill(int $plannedExpenseId): void
    {
        $details = PlannedExpenseDetail::where('planned_expense_id', $plannedExpenseId)->get();

        $this->refresh($details, fn (Model $detail, Carbon $date) => $this->billIsDueOn($detail, $date));
    }

    public function refreshIncome(int $plannedIncomeId): void
    {
        $details = PlannedIncomeDetail::where('planned_income_id', $plannedIncomeId)->get();

        $this->refresh($details, fn (Model $detail, Carbon $date) => $this->incomeIsPaidOn($detail, $date));
    }

    // Budget details start on first_date_of_change (blank: always in effect),
    // and the plan's expenses point at them, so they're let go of first.
    public function refreshBudget(int $plannedBudgetId): void
    {
        $details = PlannedBudgetDetail::where('planned_budget_id', $plannedBudgetId)->get();

        $this->refresh(
            $details,
            fn (Model $detail, Carbon $date) => $this->budgetIsDueOn($detail, $date),
            'first_date_of_change',
        );
    }

    // Deletes a detail row and any revert that belongs to it.
    public function deleteDetail(Model $detail): void
    {
        $detail::where('revert_of_detail_id', $detail->id)->get()->each(fn ($revert) => $this->deleteRow($revert));
        $this->deleteRow($detail);
    }

    // The plan's expenses can point at a budget detail: let go of it first.
    private function deleteRow(Model $detail): void
    {
        if ($detail instanceof PlannedBudgetDetail) {
            rowByRow(Expense::where('planned_budget_detail_id', $detail->id), ['planned_budget_detail_id' => null]);
        }

        $detail->delete();
    }

    private function refresh(Collection $details, callable $isDueOn, string $dateField = 'effective_date'): void
    {
        $this->dateField = $dateField;

        ChangeRecorder::paused(function () use ($details, $isDueOn) {
            $today = Carbon::today();
            $oneTimeIds = $details->where('one_time', true)->pluck('id');

            // Reverts whose change is gone, or no longer one-time.
            foreach ($details->whereNotNull('revert_of_detail_id') as $revert) {
                if (!$oneTimeIds->contains($revert->revert_of_detail_id) && $this->date($revert)->gt($today)) {
                    $this->deleteRow($revert);
                }
            }

            // Plain rows: neither one-time changes nor reverts.
            $plain = $details->filter(fn ($detail) => !$detail->one_time && !$detail->revert_of_detail_id);

            foreach ($details->where('one_time', true) as $change) {
                $reverts = $details->where('revert_of_detail_id', $change->id);

                // Already back to normal: leave it.
                if ($reverts->contains(fn ($revert) => $this->date($revert)->lte($today))) {
                    continue;
                }

                $reverts->each(fn ($revert) => $this->deleteRow($revert));

                $start = $this->date($change);
                $occurrence = $this->firstOccurrence($change, $start, $isDueOn);

                if (!$occurrence) {
                    continue;
                }

                $revertDate = $occurrence->copy()->addDay();

                // A change already starts between the two: it ends the one-time
                // change, so nothing needs to go back.
                $laterChange = $plain->contains(fn ($detail) =>
                    $this->date($detail)->gt($start) && $this->date($detail)->lte($revertDate)
                );
                if ($laterChange) {
                    continue;
                }

                // The details in effect just before the change (a monthly income
                // can have more than one row on the same date).
                $before = $plain->filter(fn ($detail) => $this->date($detail)->lt($start));
                if ($before->isEmpty()) {
                    continue;
                }
                $latest = $before->max(fn ($detail) => $this->date($detail)->toDateString());

                foreach ($before->filter(fn ($detail) => $this->date($detail)->toDateString() === $latest) as $base) {
                    $revert = $base->replicate();
                    $revert->{$this->dateField} = $revertDate->toDateString();
                    if ($revert instanceof PlannedBudgetDetail) {
                        $revert->last_date_before_change = $occurrence->toDateString();
                    }
                    $revert->one_time = false;
                    $revert->revert_of_detail_id = $change->id;
                    $revert->save();
                }
            }
        });
    }

    // The first bill or pay on or after $from, looking up to two years ahead.
    private function firstOccurrence(Model $detail, Carbon $from, callable $isDueOn): ?Carbon
    {
        // Weekly budget items: the next budget day of their weekly budget.
        if ($detail instanceof PlannedBudgetDetail && $detail->frequency === 'weekly') {
            return $this->generateBudgetsService->nextBudgetDate(
                $from,
                PlannedBudget::whereKey($detail->planned_budget_id)->value('weekly_budget_id'),
            );
        }

        $date = $from->copy()->startOfDay();
        $last = $date->copy()->addYears(2);

        for (; $date->lte($last); $date->addDay()) {
            if ($isDueOn($detail, $date)) {
                return $date->copy();
            }
        }

        return null;
    }

    // Same rules as GenerateBillsService::generateBills.
    private function billIsDueOn(Model $detail, Carbon $date): bool
    {
        $anchor = $detail->due_date_for_biweekly_quarterly_yearly_onetime
            ? Carbon::parse($detail->due_date_for_biweekly_quarterly_yearly_onetime)->startOfDay()
            : null;

        switch ($detail->frequency) {
            case 'weekly':
                return $date->englishDayOfWeek === $detail->day_of_week_for_weekly_biweekly;
            case 'biweekly':
                return $anchor && $date->gte($anchor) && $anchor->diffInDays($date) % 14 === 0;
            case 'monthly':
                return $detail->day_due_for_monthly
                    && $date->day === min((int) $detail->day_due_for_monthly, $date->daysInMonth);
            case 'quarterly':
                return $anchor && $date->gte($anchor) && $this->sameDayEveryMonths($date, $anchor, 3);
            case 'yearly':
                return $anchor && $date->gte($anchor) && $this->sameDayEveryMonths($date, $anchor, 12);
            case 'onetime':
                return $anchor && $date->isSameDay($anchor);
        }

        return false;
    }

    // Same rules as GetIncomesService::getIncomes.
    private function incomeIsPaidOn(Model $detail, Carbon $date): bool
    {
        $anchor = Carbon::parse(
            $detail->deposit_date_for_biweekly_quarterly_yearly_onetime ?: $detail->effective_date
        )->startOfDay();

        switch ($detail->frequency) {
            case 'weekly':
                return $date->englishDayOfWeek === $detail->day_of_week_for_weekly;
            case 'biweekly':
                return (int) $anchor->diffInDays($date, false) % 14 === 0;
            case 'monthly':
                return $detail->day_deposited_for_monthly
                    && $date->day === min((int) $detail->day_deposited_for_monthly, $date->daysInMonth);
            case 'quarterly':
                return $detail->deposit_date_for_biweekly_quarterly_yearly_onetime
                    && $this->sameDayEveryMonths($date, $anchor, 3);
            case 'yearly':
                return $detail->deposit_date_for_biweekly_quarterly_yearly_onetime
                    && $this->sameDayEveryMonths($date, $anchor, 12);
            case 'onetime':
                return $date->isSameDay($anchor);
        }

        return false;
    }

    // Same rules as GenerateBudgetsService::pushBudgets. (Weekly items go into
    // each week's budget: see firstOccurrence.)
    private function budgetIsDueOn(Model $detail, Carbon $date): bool
    {
        $anchor = $detail->date_for_biweekly_quarterly_yearly_onetime
            ? Carbon::parse($detail->date_for_biweekly_quarterly_yearly_onetime)->startOfDay()
            : null;

        switch ($detail->frequency) {
            case 'monthly':
                return $detail->day_for_monthly
                    && $date->day === min((int) $detail->day_for_monthly, $date->daysInMonth);
            case 'quarterly':
                return $anchor && $date->gte($anchor) && $this->sameDayEveryMonths($date, $anchor, 3);
            case 'yearly':
                return $anchor && $date->gte($anchor) && $this->sameDayEveryMonths($date, $anchor, 12);
            case 'onetime':
                return $anchor && $date->isSameDay($anchor);
        }

        return false;
    }

    private function sameDayEveryMonths(Carbon $date, Carbon $anchor, int $interval): bool
    {
        $months = ($date->year - $anchor->year) * 12 + ($date->month - $anchor->month);

        return $months % $interval === 0
            && $anchor->copy()->addMonthsNoOverflow($months)->isSameDay($date);
    }

    // Which column says when a detail starts (see refresh).
    private string $dateField = 'effective_date';

    // When a detail starts. A budget detail with no date has always been in effect.
    private function date(Model $detail): Carbon
    {
        $value = $detail->{$this->dateField};

        return $value ? Carbon::parse($value)->startOfDay() : Carbon::create(1900, 1, 1);
    }
}
