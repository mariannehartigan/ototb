<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Income;
use App\Models\PlannedIncomeDetail;
use App\Services\MakePlanService;
use App\Services\OneTimeChangeService;

class PlannedIncomeDetailController extends Controller
{
    public function store(Request $request)
    {
        //
    }


    public function update(Request $request, PlannedIncomeDetail $plannedincomedetail, MakePlanService $makePlanService, OneTimeChangeService $oneTimeChangeService) {
        abort_unless(
            (int) $plannedincomedetail->plannedIncome?->account_id === activeAccountId(),
            403
        );

        $plannedincomedetail->update([
            'amount' => $request->amount,
            'frequency' => $request->frequency,
            'day_of_week_for_weekly' => $request->day_of_week_for_weekly,
            'day_deposited_for_monthly' => $request->day_deposited_for_monthly,
            'tithe' => $request->tithe,
            'deposit_date_for_biweekly_quarterly_yearly_onetime' => $request->deposit_date_for_biweekly_quarterly_yearly_onetime,
            'effective_date' => $request->effective_date,
            // An edited revert (the row after a one-time change) is kept as it is.
            'revert_of_detail_id' => null,
        ]);

        $oneTimeChangeService->refreshIncome($plannedincomedetail->planned_income_id);

        // "Tithe from this income" was ticked or unticked: change it on the
        // incomes not received yet, so the new plan adds or takes away their
        // tithes. Received incomes and paid tithes are left alone.
        if ($plannedincomedetail->wasChanged('tithe')) {
            $this->updateTitheOnUnreceivedIncomes($plannedincomedetail);
        }

        // Anything that changes when or how much it pays: re-plan (e.g. a
        // yearly income moved to July 10 no longer arrives on its old date).
        if ($plannedincomedetail->wasChanged([
            'amount', 'frequency', 'day_of_week_for_weekly', 'day_deposited_for_monthly',
            'tithe', 'deposit_date_for_biweekly_quarterly_yearly_onetime', 'effective_date',
        ])) {
            $makePlanService->rerunPlans();
        }

        return back();
    }


    // The incomes this detail covers: from its effective date until the next
    // change to the same income takes effect.
    private function updateTitheOnUnreceivedIncomes(PlannedIncomeDetail $detail): void {
        $nextChangeDate = PlannedIncomeDetail::where('planned_income_id', $detail->planned_income_id)
            ->where('id', '!=', $detail->id)
            ->whereDate('effective_date', '>', $detail->effective_date ?? '0000-01-01')
            ->min('effective_date');

        Income::where('account_id', activeAccountId())
            ->where('planned_income_id', $detail->planned_income_id)
            ->where('received', false)
            ->when($detail->effective_date, fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($nextChangeDate, fn ($query, $date) => $query->whereDate('date', '<', $date))
            ->update(['tithe' => (bool) $detail->tithe]);
    }

}
