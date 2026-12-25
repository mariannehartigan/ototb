<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Expense;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\WeeklyBudget;
use App\Services\MakePlanService;

// The extra weekly budgets (Budget tab, Weekly section): each has an
// optional name, its own day and the account it's taken from. (The first weekly budget is on the
// settings: see SettingController::budget.)
class WeeklyBudgetController extends Controller
{
    private const DAYS = 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday';

    public function __construct(private MakePlanService $makePlanService) {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'day_of_week' => ['required', self::DAYS],
            'account_taken_from' => ['nullable', 'string', 'max:255'],
            'save_for_five_budget_months' => ['sometimes', 'boolean'],
        ]);

        WeeklyBudget::create([
            ...$validated,
            // No name: "Weekly Budget", or "Weekly Budget 2" etc. if that's taken.
            'name' => $validated['name'] ?: WeeklyBudget::nextDefaultName(activeAccountId()),
            'account_id' => activeAccountId(),
        ]);

        // No items yet, so nothing in the plan changes.
        return back();
    }

    // A new name or day; the plan is worked out again so its budgets move
    // (or are called by the new name).
    public function update(Request $request, WeeklyBudget $weeklybudget)
    {
        abort_unless((int) $weeklybudget->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'day_of_week' => ['required', self::DAYS],
            'account_taken_from' => ['nullable', 'string', 'max:255'],
            'save_for_five_budget_months' => ['sometimes', 'boolean'],
        ]);

        $weeklybudget->update([
            ...$validated,
            // Name cleared: back to a default name not used by another one.
            'name' => $validated['name'] ?: WeeklyBudget::nextDefaultName(activeAccountId(), $weeklybudget->id),
        ]);

        if ($weeklybudget->wasChanged()) {
            $this->makePlanService->rerunPlans();
        }

        return back();
    }

    // Deletes a weekly budget and its items. Its budgets from this month on
    // that aren't paid are taken out of the plan; paid ones (and earlier
    // months) are kept. Then the plan is worked out again without it.
    public function destroy(WeeklyBudget $weeklybudget)
    {
        abort_unless((int) $weeklybudget->account_id === activeAccountId(), 403);

        DB::transaction(function () use ($weeklybudget) {
            Expense::where('account_id', activeAccountId())
                ->where('weekly_budget_id', $weeklybudget->id)
                ->where('paid', false)
                ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
                ->delete();

            // Paid ones keep their weekly_budget_id (null would make them the
            // first weekly budget's).

            foreach (PlannedBudget::where('weekly_budget_id', $weeklybudget->id)->get() as $plannedBudget) {
                Expense::where('planned_budget_id', $plannedBudget->id)
                    ->update(['planned_budget_id' => null, 'planned_budget_detail_id' => null]);
                PlannedBudgetDetail::where('planned_budget_id', $plannedBudget->id)->delete();
                $plannedBudget->delete();
            }

            $weeklybudget->delete();
        });

        $this->makePlanService->rerunPlans();

        return back();
    }
}
