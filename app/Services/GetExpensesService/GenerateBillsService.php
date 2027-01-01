<?php

namespace App\Services\GetExpensesService;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\PlannedExpense;
use App\Models\Expense;
use App\Models\Income;

class GenerateBillsService
{
    // Expects $expenses to already contain this month's budgets
    // (GenerateBudgetsService runs first), because budgets count
    // toward the expense/income ratio.
    public function generateBillsArray(Carbon $date, array &$expenses): void {

        $monthStart = $date->copy()->startOfMonth();

        // Every bill payment due this month, according to the current planned expenses.
        $bills = $this->generateBills($monthStart);

        // Next month's payments, so a moved bill can use its real next due date
        // (and next month's amount, if it changes).
        $nextMonthBills = $this->generateBills($monthStart->copy()->addMonthNoOverflow());

        // New user: no plan exists for any earlier month.
        $isNewUser = !Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '<', $monthStart->toDateString())
            ->exists();

        $covered = $isNewUser ? [] : $this->findCoveredPayments($monthStart);

        $incomes = $this->getIncomeItems($monthStart);
        $firstIncomeDate = $incomes[0]['date'] ?? null;

        $moves = $this->decideMoves($bills, $expenses, $incomes);

        // Next month's payments for each bill, in date order, used up as bills are moved.
        $nextPayments = [];
        foreach ($nextMonthBills as $nextBill) {
            $nextPayments[$nextBill['planned_expense_id']][] = $nextBill;
        }

        foreach ($bills as $index => $bill) {

            $isCovered = isset($covered[$this->paymentKey($bill)]);
            $isBeforeIncome = $firstIncomeDate === null || $bill['date'] < $firstIncomeDate;
            $move = $moves[$index];

            $nextPayment = $move && !empty($nextPayments[$bill['planned_expense_id']])
                ? array_shift($nextPayments[$bill['planned_expense_id']])
                : null;

            // This month's payment.
            if ($isNewUser) {

                // Kept, or nowhere to move it to (e.g. quarterly bill with no payment next month).
                if (!$move || !$nextPayment) {
                    $expenses[] = $this->markFundFromPreviousMonth($bill, $isBeforeIncome);
                }

            } elseif (!$isCovered) {

                // Not covered by last month's plan (new or changed bill):
                // it has to be in this month, whatever the ratio says.
                // 'forced' marks the ones the ratio wanted to move.
                if ($move) {
                    $bill['forced'] = true;
                }
                $expenses[] = $this->markFundFromPreviousMonth($bill, $isBeforeIncome);
            }

            // Next month's payment, paid ahead from this month.
            if ($nextPayment) {
                $nextPayment['month_year'] = $monthStart->toDateString();
                $nextPayment['original_date'] = $bill['date'];
                $nextPayment['moved_to_next_month'] = true;
                $expenses[] = $nextPayment;
            }
        }

        usort($expenses, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });
    }


    // Payments already in last month's plan that are dated in this month.
    // A payment is covered only if the bill, date and amount all still match
    // (so a changed bill gets a new payment as well as the old one).
    private function findCoveredPayments(Carbon $monthStart): array {

        $previousPlanExpenses = Expense::where('account_id', activeAccountId())
            ->whereNotNull('planned_expense_id')
            ->whereDate('month_year', $monthStart->copy()->subMonthNoOverflow()->toDateString())
            ->whereBetween('date', [
                $monthStart->toDateString(),
                $monthStart->copy()->endOfMonth()->toDateString(),
            ])
            ->get(['planned_expense_id', 'date', 'amount']);

        // Add up pieces of split expenses (same bill and date) before comparing.
        $totals = [];

        foreach ($previousPlanExpenses as $expense) {
            $key = $expense->planned_expense_id . '|' . Carbon::parse($expense->date)->toDateString();
            $totals[$key] = ($totals[$key] ?? 0) + $this->toCents($expense->amount);
        }

        $covered = [];

        foreach ($totals as $key => $cents) {
            [$plannedExpenseId, $date] = explode('|', $key);
            $covered[$this->paymentKey([
                'planned_expense_id' => $plannedExpenseId,
                'date' => $date,
                'amount' => $cents / 100,
            ])] = true;
        }

        return $covered;
    }


    private function paymentKey(array $bill): string {
        return $bill['planned_expense_id'] . '|' .
            $bill['date'] . '|' .
            $this->toCents($bill['amount'] ?? 0);
    }


    // No income before the due date: it gets assigned to an income
    // in the previous month, even if those dates have passed.
    private function markFundFromPreviousMonth(array $bill, bool $isBeforeIncome): array {
        if ($isBeforeIncome) {
            $bill['fund_from_previous_month'] = true;
        }
        return $bill;
    }


    private function toCents($amount): int {
        return (int) round(((float) $amount) * 100);
    }


    private function getIncomeItems(Carbon $monthStart): array {

        return Income::where('account_id', activeAccountId())
            ->whereBetween('date', [
                $monthStart->toDateString(),
                $monthStart->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get(['date', 'amount'])
            ->map(fn ($income) => [
                'date' => Carbon::parse($income->date)->toDateString(),
                'cents' => $this->toCents($income->amount),
            ])
            ->all();
    }


    // Decides for each bill payment whether it stays in this month (false)
    // or moves to next month (true).
    private function decideMoves(array $bills, array $budgets, array $incomeItems): array {

        $moves = array_fill_keys(array_keys($bills), false);

        $toCents = fn ($amount) => $this->toCents($amount);

        $totalIncome = array_sum(array_column($incomeItems, 'cents'));

        // No income this month: every bill is due before any income comes in.
        if ($totalIncome === 0) {
            return array_fill_keys(array_keys($bills), true);
        }

        $firstIncomeDate = $incomeItems[0]['date'];

        $budgetItems = array_map(fn ($budget) => [
            'date' => $budget['date'],
            'cents' => $toCents($budget['amount'] ?? 0),
        ], $budgets);

        $totalExpenses =
            array_sum(array_column($budgetItems, 'cents')) +
            array_sum(array_map(fn ($bill) => $toCents($bill['amount'] ?? 0), $bills));

        // Ratio = total expenses / total income, kept as a fraction
        // ($totalExpenses / $totalIncome) so it can be compared by cross-multiplying.

        // STEP 1: Bills due before any income comes in move to next month.
        $remaining = [];

        foreach ($bills as $index => $bill) {
            if ($bill['date'] < $firstIncomeDate) {
                $moves[$index] = true;
            } else {
                $remaining[] = $index;
            }
        }

        // STEP 2: Work from the bill due last in the month up to the first.
        usort($remaining, function ($a, $b) use ($bills) {
            return strcmp($bills[$b]['date'], $bills[$a]['date']) ?: ($b <=> $a);
        });

        $sumUpTo = function (array $items, string $date): int {
            $sum = 0;
            foreach ($items as $item) {
                if ($item['date'] <= $date) {
                    $sum += $item['cents'];
                }
            }
            return $sum;
        };

        foreach ($remaining as $index) {

            $billDate = $bills[$index]['date'];

            // Expenses due up to and including this bill's date that are
            // still in this month (budgets + bills not moved).
            $billItems = [];
            foreach ($remaining as $other) {
                if (!$moves[$other]) {
                    $billItems[] = [
                        'date' => $bills[$other]['date'],
                        'cents' => $toCents($bills[$other]['amount'] ?? 0),
                    ];
                }
            }

            $expensesToPoint = $sumUpTo($budgetItems, $billDate) + $sumUpTo($billItems, $billDate);
            $incomeToPoint = $sumUpTo($incomeItems, $billDate);

            // expensesToPoint / incomeToPoint > totalExpenses / totalIncome
            if ($expensesToPoint * $totalIncome > $totalExpenses * $incomeToPoint) {
                $moves[$index] = true;
            }
        }

        return $moves;
    }


    // Every bill payment due in a month, as the bills stand (their changes
    // from when they take effect), e.g. for Income & Expenses' month by
    // month totals (CashflowSummaryController).
    public function billsDueIn(Carbon $date): array {
        return $this->generateBills($date);
    }

    private function generateBills(Carbon $date): array {

        $bills = [];

        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $plannedExpenses = PlannedExpense::with([
            'plannedExpenseDetails' => function ($query) use ($endOfMonth) {
                $query->whereDate('effective_date', '<=', $endOfMonth)
                    ->orderBy('effective_date')
                    ->orderBy('id');
            }
        ])
        ->where('account_id', activeAccountId())
        ->whereDate('start_date', '<=', $endOfMonth)
        ->where(function ($query) use ($startOfMonth) {
            $query->whereNull('end_date')
                ->orWhereDate('end_date', '>=', $startOfMonth);
        })
        ->get();

        foreach ($plannedExpenses as $plannedExpense) {

            $details = $plannedExpense->plannedExpenseDetails;

            if ($details->isEmpty()) {
                continue;
            }

            $dueDate = $startOfMonth->copy();

            while ($dueDate->lte($endOfMonth)) {

                if (
                    ($plannedExpense->start_date &&
                        $dueDate->lt(Carbon::parse($plannedExpense->start_date))) ||
                    ($plannedExpense->end_date &&
                        $dueDate->gt(Carbon::parse($plannedExpense->end_date)))
                ) {
                    $dueDate->addDay();
                    continue;
                }

                $detail = $details
                    ->filter(function ($item) use ($dueDate) {
                        return Carbon::parse($item->effective_date)
                            ->lte($dueDate);
                    })
                    ->last();

                if (!$detail) {
                    $dueDate->addDay();
                    continue;
                }

                $isDue = false;

                switch ($detail->frequency) {

                    case 'weekly':
                        $isDue = $dueDate->englishDayOfWeek ===
                            $detail->day_of_week_for_weekly_biweekly;
                        break;

                    case 'biweekly':
                        $isDue = $this->isRecurringDate(
                            $dueDate,
                            $detail->due_date_for_biweekly_quarterly_yearly_onetime,
                            14
                        );
                        break;

                    case 'monthly':
                        $day = min(
                            $detail->day_due_for_monthly,
                            $dueDate->daysInMonth
                        );

                        $isDue = $dueDate->day === $day;
                        break;

                    case 'quarterly':
                        $isDue = $this->isRecurringMonth(
                            $dueDate,
                            $detail->due_date_for_biweekly_quarterly_yearly_onetime,
                            3
                        );
                        break;

                    case 'yearly':
                        $isDue = $this->isRecurringMonth(
                            $dueDate,
                            $detail->due_date_for_biweekly_quarterly_yearly_onetime,
                            12
                        );
                        break;

                    case 'onetime':
                        $isDue = $detail->due_date_for_biweekly_quarterly_yearly_onetime &&
                            $dueDate->isSameDay(
                                Carbon::parse($detail->due_date_for_biweekly_quarterly_yearly_onetime)
                            );
                        break;
                }

                if ($isDue) {
                    $bills[] = array_merge(
                        $plannedExpense->getAttributes(),
                        $detail->getAttributes(),
                        [
                            'id' => count($bills) + 1,
                            'month_year' => $startOfMonth->toDateString(),
                            'planned_expense_id' => $plannedExpense->id,
                            'planned_expense_detail_id' => $detail->id,
                            'date' => $dueDate->toDateString(),
                            // From the bill's Preauthorized? box (the
                            // details' own field is no longer filled in).
                            'manual_or_automatic' => $plannedExpense->preauthorized ? 'automatic' : 'manual',
                        ]
                    );
                }

                $dueDate->addDay();
            }
        }

        usort($bills, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        return $bills;
    }


    // generateBillsArray subfunction
    private function isRecurringDate(Carbon $date, ?string $anchorDate, int $intervalDays): bool {
        if (!$anchorDate) {
            return false;
        }

        $anchor = Carbon::parse($anchorDate)->startOfDay();

        if ($date->lt($anchor)) {
            return false;
        }

        return $anchor->diffInDays($date->copy()->startOfDay()) %
            $intervalDays === 0;
    }

    // generateBillsArray subfunction
    private function isRecurringMonth(Carbon $date, ?string $anchorDate, int $intervalMonths): bool {
        if (!$anchorDate) {
            return false;
        }

        $anchor = Carbon::parse($anchorDate)->startOfDay();

        if ($date->lt($anchor)) {
            return false;
        }

        $monthsDifference =
            ($date->year - $anchor->year) * 12 +
            ($date->month - $anchor->month);

        if ($monthsDifference % $intervalMonths !== 0) {
            return false;
        }

        $expectedDate = $anchor->copy()
            ->addMonthsNoOverflow($monthsDifference);

        return $date->isSameDay($expectedDate);
    }

}