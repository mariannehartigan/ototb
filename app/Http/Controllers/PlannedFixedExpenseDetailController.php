<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PlannedExpenseDetail;
use App\Services\MakePlanService;

class PlannedFixedExpenseDetailController extends Controller
{
    public function store(Request $request)
    {
        //
    }


    // Saves one of a bill's details (from the Bills table), then re-plans
    // the bills not paid yet so the change shows up.
    public function update(Request $request, PlannedExpenseDetail $plannedfixedexpensedetail, MakePlanService $makePlanService) {
        abort_unless(
            (int) $plannedfixedexpensedetail->plannedExpense?->account_id === activeAccountId(),
            403
        );

        $plannedfixedexpensedetail->update([
            'amount' => $request->amount,
            'frequency' => $request->frequency,
            'day_of_week_for_weekly_biweekly' => $request->day_of_week_for_weekly_biweekly ?: null,
            'day_due_for_monthly' => $request->day_due_for_monthly ?: null,
            'due_date_for_biweekly_quarterly_yearly_onetime' => $request->due_date_for_biweekly_quarterly_yearly_onetime ?: null,
            'account_taken_from' => $request->account_taken_from,
            'planned_income_id' => $request->planned_income_id ?: null,
            'effective_date' => $request->effective_date,
        ]);

        $makePlanService->rerunPlans();

        return back();
    }
}
