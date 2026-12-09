<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PlannedExpense;
use App\Models\PlannedExpenseDetail;
use App\Models\Income;
use App\Models\Expense;

use Carbon\Carbon;
use App\Services\MakePlanService;

class PlannedFixedExpenseController extends Controller
{
    public function __construct(
        private MakePlanService $makePlanService
    ) {}

    public function store(Request $request)
    {
        if ($request->type === 'addFutureChangeToCurrentFixedExpense') {

            // A change to an existing bill, starting on its takes-effect date.
            // (The page fills in anything left blank from the details in effect.)
            $plannedExpense = PlannedExpense::findOrFail($request->plannedFixedExpenseId);
            abort_unless((int) $plannedExpense->account_id === activeAccountId(), 403);

            PlannedExpenseDetail::create([
                'planned_expense_id' => $plannedExpense->id,
                'planned_income_id' => $request->plannedIncomeId ?: null,
                'amount' => $request->amount,
                'account_taken_from' => $request->accountTakenFrom,
                'frequency' => $request->frequency,
                'day_of_week_for_weekly_biweekly' => $request->dayOfWeekForWeeklyBiweekly ?: null,
                'day_due_for_monthly' => $request->frequency === 'monthly' ? ($request->dayDueForMonthly ?: null) : null,
                'due_date_for_biweekly_quarterly_yearly_onetime' =>
                    $request->dueDateForBiweeklyQuarterlyYearlyOnetime ?: null,
                'effective_date' => $request->effectiveDate,
            ]);

        } else {

            // NEW FixedExpense — create a brand-new PlannedFixedExpense

            // The form has no start date, so a new bill starts at the
            // beginning of this month unless dates are sent.
            $startDate = $request->startDate ?: now()->startOfMonth()->toDateString();
            $effectiveDate = $request->effectiveDate ?: $startDate;
            if ($request->frequency === 'monthly') {

                foreach ($request->monthlyPays as $pay) {

                    $plannedExpense = PlannedExpense::create([
                        'description' => $request->description,
                        'start_date' => $startDate,
                        'end_date' => $request->endDate,
                        'notes' => $request->notes,
                        'tithe' => (bool) $request->tithe, // tithe is on the bill, not its details
                        'account_id' => activeAccountId(),
                    ]);

                    PlannedExpenseDetail::create([
                        'planned_expense_id' => $plannedExpense->id,
                        'planned_income_id' => $request->plannedIncomeId,
                        'amount' => $pay['amount'],
                        'account_taken_from' => $request->accountTakenFrom,
                        'frequency' => $request->frequency,
                        'day_of_week_for_weekly_biweekly' => $request->dayOfWeekForWeeklyBiweekly,
                        'same_each_pay_for_monthly' => $request->sameEachPayForMonthly,
                        'day_due_for_monthly' => $pay['dayDueForMonthly'],
                        'tithe' => $request->tithe,
                        'effective_date' => $effectiveDate,
                    ]);
                }

            } else {

                $plannedExpense = PlannedExpense::create([
                    'description' => $request->description,
                    'start_date' => $startDate,
                    'end_date' => $request->endDate,
                    'notes' => $request->notes,
                    'tithe' => (bool) $request->tithe, // tithe is on the bill, not its details
                    'account_id' => activeAccountId(),
                ]);

                PlannedExpenseDetail::create([
                    'planned_expense_id' => $plannedExpense->id,
                    'planned_income_id' => $request->plannedIncomeId,
                    'amount' => $request->amount,
                    'account_taken_from' => $request->accountTakenFrom,
                    'frequency' => $request->frequency,
                    'day_of_week_for_weekly_biweekly' => $request->dayOfWeekForWeeklyBiweekly,
                    'due_date_for_biweekly_quarterly_yearly_onetime' =>
                        $request->dueDateForBiweeklyQuarterlyYearlyOnetime,
                    'tithe' => $request->tithe,
                    'effective_date' => $effectiveDate,
                ]);
            }
        }

        // Re-plan the months that already have a plan (making a plan again on
        // top of one would add every bill twice). With no plan yet, make one.
        $hasPlan = Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
            ->exists();

        if ($hasPlan) {
            $this->makePlanService->rerunPlans();
        } else {
            $this->makePlanService->makePlan(
                Carbon::parse($request->effectiveDate ?: ($effectiveDate ?? null))
            );
        }

        return redirect('/');
    }


// Saves the bill's own fields (description, end date, tithe, notes) and
// re-plans the bills not paid yet. Its details are saved one at a time by
// PlannedFixedExpenseDetailController.
public function update(Request $request, PlannedExpense $plannedfixedexpense)
{
    abort_unless((int) $plannedfixedexpense->account_id === activeAccountId(), 403);

    $plannedfixedexpense->update([
        'description' => $request->description,
        'start_date' => $request->startDate ?: $plannedfixedexpense->start_date,
        'end_date' => $request->endDate ?: null,
        'tithe' => (bool) $request->tithe,
        'notes' => $request->notes,
    ]);

    $this->makePlanService->rerunPlans();

    return back();
}

}
