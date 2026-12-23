<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\PlannedBudgetDetail;
use App\Services\MakePlanService;
use App\Services\OneTimeChangeService;

class PlannedBudgetDetailController extends Controller
{
    // Saves one of a budget item's details (from the Budget table), then
    // re-plans what isn't paid yet so the change shows up.
    public function update(Request $request, PlannedBudgetDetail $plannedbudgetdetail, MakePlanService $makePlanService, OneTimeChangeService $oneTimeChangeService)
    {
        abort_unless(
            (int) $plannedbudgetdetail->plannedBudget?->account_id === activeAccountId(),
            403
        );

        $frequency = $request->frequency;

        $changes = [
            'amount' => $request->amount,
            'frequency' => $frequency,
            'account_taken_from' => $request->account_taken_from ?: null,
            'day_for_monthly' => $frequency === 'monthly' ? ($request->day_for_monthly ?: null) : null,
            'date_for_biweekly_quarterly_yearly_onetime' =>
                in_array($frequency, ['quarterly', 'yearly', 'onetime'], true)
                    ? ($request->date_for_biweekly_quarterly_yearly_onetime ?: null)
                    : null,
            // An edited revert (the row after a one-time change) is kept as it is.
            'revert_of_detail_id' => null,
        ];

        // A future change's takes-effect date can be moved.
        if ($request->first_date_of_change) {
            $start = Carbon::parse($request->first_date_of_change);
            $changes['first_date_of_change'] = $start->toDateString();
            $changes['last_date_before_change'] = $start->copy()->subDay()->toDateString();
        }

        $plannedbudgetdetail->update($changes);

        $oneTimeChangeService->refreshBudget($plannedbudgetdetail->planned_budget_id);
        $makePlanService->rerunPlans();

        return back();
    }

    // Deletes a future change to a budget item (and, for a one-time change,
    // the row that puts it back), then re-plans.
    public function destroy(PlannedBudgetDetail $plannedbudgetdetail, MakePlanService $makePlanService, OneTimeChangeService $oneTimeChangeService)
    {
        abort_unless(
            (int) $plannedbudgetdetail->plannedBudget?->account_id === activeAccountId(),
            403
        );

        // A budget item keeps at least one row of details: delete the item instead.
        $plannedBudgetId = $plannedbudgetdetail->planned_budget_id;
        abort_if(PlannedBudgetDetail::where('planned_budget_id', $plannedBudgetId)->count() < 2, 422);

        $oneTimeChangeService->deleteDetail($plannedbudgetdetail);
        $oneTimeChangeService->refreshBudget($plannedBudgetId);
        $makePlanService->rerunPlans();

        return back();
    }
}
