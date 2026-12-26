<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\PlannedIncome;

class GetIncomesService
{
    public function getIncomes(Carbon $date, bool $useWorstCaseDates = false
): array
    {
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        $plannedIncomes = PlannedIncome::with([
            'plannedIncomeDetails' => function ($query) use ($monthEnd) {
                $query->whereDate('effective_date', '<=', $monthEnd)
                    ->orderBy('effective_date')
                    ->orderBy('id');
            }
        ])
            ->where('account_id', activeAccountId())
            ->whereDate('start_date', '<=', $monthEnd)
            ->where(function ($query) use ($monthStart) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $monthStart);
            })
            ->get();

        $incomes = [];

        foreach ($plannedIncomes as $plannedIncome) {

            $weeklyWeeks = [];
            $monthlyGenerated = false;

            for (
                $depositDate = $monthStart->copy();
                $depositDate->lte($monthEnd);
                $depositDate->addDay()
            ) {
                // Respect the planned income's start and end dates.
                if (
                    $depositDate->lt(Carbon::parse($plannedIncome->start_date)) ||
                    (
                        $plannedIncome->end_date &&
                        $depositDate->gt(Carbon::parse($plannedIncome->end_date))
                    )
                ) {
                    continue;
                }

                // Get details effective on this particular date.
                $details = $plannedIncome->plannedIncomeDetails
                    ->filter(function ($detail) use ($depositDate) {
                        return Carbon::parse($detail->effective_date)
                            ->startOfDay()
                            ->lte($depositDate);
                    });

                if ($details->isEmpty()) {
                    continue;
                }

                // Use the latest effective-date group.
                // This supports multiple monthly paydays.
                $latestEffectiveDate = $details
                    ->max('effective_date');

                $currentDetails = $details
                    ->filter(fn ($detail) =>
                        $detail->effective_date == $latestEffectiveDate
                    );

                foreach ($currentDetails as $detail) {

                    $shouldGenerate = false;

                    switch ($detail->frequency) {

                        case 'weekly':

                            if ($useWorstCaseDates) {

                                $shouldGenerate = in_array(
                                    $depositDate->day,
                                    [7, 14, 21, 28]
                                );

                            } else {

                                $weekStart = $depositDate->copy()
                                    ->startOfWeek(Carbon::SUNDAY)
                                    ->toDateString();

                                if (
                                    !isset($weeklyWeeks[$weekStart]) &&
                                    $depositDate->englishDayOfWeek ===
                                        $detail->day_of_week_for_weekly
                                ) {
                                    $shouldGenerate = true;
                                    $weeklyWeeks[$weekStart] = true;
                                }
                            }

                            break;

                        case 'biweekly':

                            if ($useWorstCaseDates) {

                                $shouldGenerate = in_array(
                                    $depositDate->day,
                                    [14, 28]
                                );

                            } else {

                                // Every 14 days from the pay date entered
                                // (before or after it).
                                $days = (int) $this->anchor($detail)->diffInDays(
                                    $depositDate,
                                    false
                                );

                                $shouldGenerate = $days % 14 === 0;
                            }

                            break;

                        case 'monthly':

                            $day = min(
                                (int) $detail->day_deposited_for_monthly,
                                $depositDate->daysInMonth
                            );

                            if (
                                !$monthlyGenerated &&
                                $depositDate->day === $day
                            ) {
                                $shouldGenerate = true;
                            }

                            break;

                        // Quarterly and yearly: only on the month and day
                        // entered (none picked yet: not planned).
                        case 'quarterly':

                            $shouldGenerate = $this->hasPayDate($detail) && $this->isRecurringDate(
                                $depositDate,
                                $this->anchor($detail),
                                3
                            );

                            break;

                        case 'yearly':

                            $shouldGenerate = $this->hasPayDate($detail) && $this->isRecurringDate(
                                $depositDate,
                                $this->anchor($detail),
                                12
                            );

                            break;

                        case 'onetime':

                            $shouldGenerate = $depositDate->isSameDay(
                                $this->anchor($detail)
                            );

                            break;
                    }

                    if (!$shouldGenerate) {
                        continue;
                    }

                    $incomes[] = [
                        'planned_income_id' => $plannedIncome->id,
                        'planned_income_detail_id' => $detail->id,
                        'date' => $depositDate->toDateString(),
                        'description' => $plannedIncome->description,
                        'frequency' => $detail->frequency,
                        'amount' => $detail->amount,
                        'remaining' => $detail->amount,
                        'tithe' => (bool) $detail->tithe,
                        'debit_credit_account_id' => $plannedIncome->debit_credit_account_id,
                        'account_id' => activeAccountId(),
                    ];

                    // Allow multiple monthly pays on the same
                    // effective schedule, but only one monthly
                    // payment cycle per month.
                    if ($detail->frequency === 'monthly') {
                        // Set after processing all monthly details,
                        // not here, so multiple paydays can work.
                    }
                }
            }
        }

        usort($incomes, fn ($a, $b) =>
            strcmp($a['date'], $b['date'])
        );

        return $incomes;
    }

    // The pay date entered for a biweekly, quarterly, yearly or one-time
    // income (its schedule runs from it), or else when the details take effect.
    private function anchor($detail): Carbon
    {
        return Carbon::parse(
            $detail->deposit_date_for_biweekly_quarterly_yearly_onetime ?: $detail->effective_date
        )->startOfDay();
    }

    private function hasPayDate($detail): bool
    {
        return (bool) $detail->deposit_date_for_biweekly_quarterly_yearly_onetime;
    }

    // Whether $date is a whole number of $intervalMonths before or after the
    // anchor, on the same day of the month (or the month's last day if the
    // month is shorter). Dates before the details take effect never get this far.
    private function isRecurringDate(
        Carbon $date,
        Carbon $anchor,
        int $intervalMonths
    ): bool {
        $anchor = $anchor->copy()->startOfDay();

        $months =
            ($date->year - $anchor->year) * 12 +
            ($date->month - $anchor->month);

        if ($months % $intervalMonths !== 0) {
            return false;
        }

        return $anchor
            ->addMonthsNoOverflow($months)
            ->isSameDay($date);
    }
}
