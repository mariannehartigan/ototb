<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Expense;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\WeeklyBudget;
use App\Services\MakePlanService;
use App\Services\OneTimeChangeService;
use Illuminate\Support\Facades\DB;

class PlannedBudgetController extends Controller
{
    public function __construct(
        private MakePlanService $makePlanService,
        private OneTimeChangeService $oneTimeChangeService,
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

            // A weekly item goes in the weekly budget it was added to (none:
            // the first one, on the settings).
            $weeklyBudgetId = $request->frequency === 'weekly' ? ($request->weeklyBudgetId ?: null) : null;
            abort_if($weeklyBudgetId && !WeeklyBudget::whereKey($weeklyBudgetId)->where('account_id', activeAccountId())->exists(), 403);

            $request->validate(['startingAmount' => ['nullable', 'numeric']]);

            $plannedBudget = PlannedBudget::create([
                'description' => $request->description,
                'weekly_budget_id' => $weeklyBudgetId,
                'end_date' => $request->endDate ?: null,
                'tithe' => (bool) $request->tithe,
                'notes' => $request->notes,
                'account_id' => activeAccountId(),
            ]);

            // Its balance (in the Plan tab's Balances; made with the item, at
            // nothing) starts at the starting amount typed in.
            if ($request->filled('startingAmount')) {
                $plannedBudget->budgetBalances()->update(['amount' => round((float) $request->startingAmount, 2)]);
            }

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
            // A one-time change applies to one budget, then it goes back.
            'one_time' => $request->type === 'addFutureChangeToCurrentBudget' && $request->boolean('oneTime'),
        ]);

        $this->oneTimeChangeService->refreshBudget($plannedBudget->id);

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

    // Deletes a budget item. Its budgets from this month on that aren't paid
    // are taken out of the plan; paid ones (and earlier months) are kept, no
    // longer linked to it. Then the plan is worked out again without it.
    // Deleted on the Budget tab, its balance stays on the Plan tab as a line
    // of its own (so it can be run down to zero there and deleted there
    // later). Deleted from the Plan tab (withBalance), the balance goes too.
    public function destroy(Request $request, PlannedBudget $plannedbudget)
    {
        abort_unless((int) $plannedbudget->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($request, $plannedbudget) {
            if (! $request->boolean('withBalance')) {
                $group = $plannedbudget->budgetBalances()->min('id');
                if ($group) {
                    $plannedbudget->budgetBalances()->update([
                        'is_plan_only' => true,
                        'plan_only_group' => $group,
                        'planned_budget_id' => null,
                    ]);
                }
            }

            Expense::where('account_id', activeAccountId())
                ->where('planned_budget_id', $plannedbudget->id)
                ->where('paid', false)
                ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
                ->delete();

            Expense::where('planned_budget_id', $plannedbudget->id)
                ->update(['planned_budget_id' => null, 'planned_budget_detail_id' => null]);

            PlannedBudgetDetail::where('planned_budget_id', $plannedbudget->id)->delete();
            $plannedbudget->delete();
        });

        $this->makePlanService->rerunPlans();

        return back();
    }
}
