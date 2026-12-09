<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Expense;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Services\MakePlanService;

class PlannedBudgetController extends Controller
{
    public function __construct(
        private MakePlanService $makePlanService
    ) {}

    // Adds a budget item, or a future change to one (from the Budget tab).
    // A change starts on its takes-effect date; the page fills in anything
    // left blank from the details in effect then.
    public function store(Request $request)
    {
        if ($request->type === 'addFutureChangeToCurrentBudget') {

            $plannedBudget = PlannedBudget::findOrFail($request->plannedBudgetId);
            abort_unless((int) $plannedBudget->account_id === activeAccountId(), 403);

            $effectiveDate = Carbon::parse($request->effectiveDate);

        } else {

            $plannedBudget = PlannedBudget::create([
                'description' => $request->description,
                'end_date' => $request->endDate ?: null,
                'tithe' => (bool) $request->tithe,
                'notes' => $request->notes,
                'account_id' => activeAccountId(),
            ]);

            // A new budget item starts at the beginning of this month.
            $effectiveDate = now()->startOfMonth();
        }

        PlannedBudgetDetail::create([
            'planned_budget_id' => $plannedBudget->id,
            'frequency' => $request->frequency,
            'amount' => $request->amount,
            'account_taken_from' => $request->accountTakenFrom ?: null,
            'day_for_monthly' => $request->frequency === 'monthly' ? ($request->dayForMonthly ?: null) : null,
            'date_for_biweekly_quarterly_yearly_onetime' =>
                in_array($request->frequency, ['quarterly', 'yearly', 'onetime'], true)
                    ? ($request->dateForQuarterlyYearlyOnetime ?: null)
                    : null,
            'first_date_of_change' => $effectiveDate->toDateString(),
            'last_date_before_change' => $effectiveDate->copy()->subDay()->toDateString(),
        ]);

        // Re-plan the months that already have a plan (making a plan again on
        // top of one would add everything twice). With no plan yet, make one.
        $hasPlan = Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
            ->exists();

        if ($hasPlan) {
            $this->makePlanService->rerunPlans();
        } else {
            $this->makePlanService->makePlan($effectiveDate);
        }

        return redirect('/');
    }

    // Saves the budget item's own fields (description, end date, tithe,
    // notes) and re-plans what isn't paid yet. Its details are saved one at a
    // time by PlannedBudgetDetailController.
    public function update(Request $request, PlannedBudget $plannedbudget)
    {
        abort_unless((int) $plannedbudget->account_id === activeAccountId(), 403);

        $plannedbudget->update([
            'description' => $request->description,
            'end_date' => $request->endDate ?: null,
            'tithe' => (bool) $request->tithe,
            'notes' => $request->notes,
        ]);

        $this->makePlanService->rerunPlans();

        return back();
    }
}
