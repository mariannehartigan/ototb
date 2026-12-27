<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\BudgetBalance;
use App\Models\Expense;
use App\Models\PlannedBudget;
use App\Models\PlannedBudgetDetail;
use App\Models\Setting;
use App\Models\WeeklyBudget;
use App\Services\MakePlanService;

class SettingController extends Controller
{
    public function update(Request $request, Setting $setting, MakePlanService $makePlanService)
    {
        abort_unless($setting->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'tithe' => ['required', 'boolean'],
            'tithe_all_incomes' => ['sometimes', 'boolean'],
            'split_expenses' => ['required', 'boolean'],
            'split_expenses_minimum' => ['nullable', 'numeric', 'min:0'],
            'show_mortgage' => ['sometimes', 'boolean'],
        ]);

        $setting->update([
            'tithe' => $validated['tithe'],
            'tithe_all_incomes' => $validated['tithe_all_incomes'] ?? $setting->tithe_all_incomes,
            'split_expenses' => $validated['split_expenses'],
            // Blank means no minimum.
            'split_expenses_minimum' => $validated['split_expenses_minimum'] ?? 0,
            'show_mortgage' => $validated['show_mortgage'] ?? $setting->show_mortgage,
        ]);

        // Tithes and splitting both change the plan's expenses, so re-run the plan.
        if ($setting->wasChanged(['tithe', 'tithe_all_incomes', 'split_expenses', 'split_expenses_minimum'])) {
            $makePlanService->rerunPlans();
        }

        return back();
    }

    // The first weekly budget (Budget tab, Weekly section): whether there is
    // one, the day of the week it's available (saved on the settings in effect
    // today), its name and the account it's taken from. Then the plan is re-run so the weekly budgets move.
    // (Extra weekly budgets: WeeklyBudgetController.)
    public function budget(Request $request, Setting $setting, MakePlanService $makePlanService)
    {
        abort_unless($setting->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'use_budget' => ['required', 'boolean'],
            'budget_day_of_week' => ['nullable', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'weekly_budget_name' => ['nullable', 'string', 'max:255'],
            'weekly_budget_account' => ['nullable', 'string', 'max:255'],
            'save_for_five_budget_months' => ['sometimes', 'boolean'],
        ]);

        foreach (['weekly_budget_name', 'weekly_budget_account'] as $field) {
            if ($request->has($field)) {
                $setting->update([$field => $validated[$field] ?: null]);
            }
        }

        $change = $this->settingChangeNow($setting);
        abort_unless($change, 404);

        $change->update([
            'use_budget' => $validated['use_budget'],
            // Keep the day when the weekly budget is turned off, for turning it back on.
            'budget_day_of_week' => $validated['budget_day_of_week'] ?: $change->budget_day_of_week,
            'save_for_five_budget_months' => $validated['save_for_five_budget_months'] ?? $change->save_for_five_budget_months,
        ]);

        if ($change->wasChanged(['use_budget', 'budget_day_of_week', 'save_for_five_budget_months']) || $setting->wasChanged(['weekly_budget_name', 'weekly_budget_account'])) {
            $makePlanService->rerunPlans();
        }

        return back();
    }

    /**
     * Deletes the first weekly budget (the one on the settings) and its
     * items: taken out of the plan from this month on, except what's already
     * paid. If there are other weekly budgets, the next one takes its place
     * (its name, day, account and items move onto the settings); if not, the
     * first one is left empty, with the default name.
     */
    public function deleteBudget(Setting $setting, MakePlanService $makePlanService)
    {
        abort_unless($setting->account_id === activeAccountId(), 403);

        $change = $this->settingChangeNow($setting);
        abort_unless($change, 404);

        DB::transaction(function () use ($setting, $change) {
            Expense::where('account_id', activeAccountId())
                ->where('is_weekly_budget', true)
                ->whereNull('weekly_budget_id')
                ->where('paid', false)
                ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
                ->delete();

            // Its items: weekly now, with no weekly budget of their own.
            $plannedBudgets = PlannedBudget::where('account_id', activeAccountId())
                ->whereNull('weekly_budget_id')
                ->with('plannedBudgetDetails')
                ->get()
                ->filter(fn ($plannedBudget) => $this->frequencyNow($plannedBudget) === 'weekly');

            foreach ($plannedBudgets as $plannedBudget) {
                Expense::where('planned_budget_id', $plannedBudget->id)
                    ->update(['planned_budget_id' => null, 'planned_budget_detail_id' => null]);
                PlannedBudgetDetail::where('planned_budget_id', $plannedBudget->id)->delete();
                $plannedBudget->delete();
            }

            // Its 5-Friday savings balance and running tally go too.
            BudgetBalance::where('account_id', activeAccountId())
                ->where(fn ($query) => $query->where('is_five_week_savings', true)->orWhere('is_weekly_budget_tally', true))
                ->whereNull('weekly_budget_id')
                ->delete();

            $next = WeeklyBudget::where('account_id', activeAccountId())->orderBy('id')->first();

            if (! $next) {
                $setting->update(['weekly_budget_name' => null]);
                return;
            }

            $setting->update([
                'weekly_budget_name' => $next->name,
                'weekly_budget_account' => $next->account_taken_from,
            ]);
            $change->update([
                'use_budget' => true,
                'budget_day_of_week' => $next->day_of_week,
                'save_for_five_budget_months' => $next->save_for_five_budget_months,
            ]);

            PlannedBudget::where('weekly_budget_id', $next->id)->update(['weekly_budget_id' => null]);
            Expense::where('weekly_budget_id', $next->id)->update(['weekly_budget_id' => null]);
            BudgetBalance::where('weekly_budget_id', $next->id)->update(['weekly_budget_id' => null]);
            $next->delete();
        });

        $makePlanService->rerunPlans();

        return back();
    }

    // The settings in effect today (the latest change started by today).
    private function settingChangeNow(Setting $setting)
    {
        $today = now()->toDateString();

        return $setting->settingChanges()
            ->where(fn ($query) => $query->whereNull('first_date_of_change')->orWhereDate('first_date_of_change', '<=', $today))
            ->orderByDesc('id')
            ->first()
            ?? $setting->settingChanges()->orderByDesc('id')->first();
    }

    // A budget item's frequency now (as the Budget tab decides its section).
    private function frequencyNow(PlannedBudget $plannedBudget): ?string
    {
        $today = now()->toDateString();
        $details = $plannedBudget->plannedBudgetDetails->sortBy(fn ($detail) => $detail->first_date_of_change ?? '')->values();
        $started = $details->filter(fn ($detail) => ! $detail->first_date_of_change || $detail->first_date_of_change <= $today);

        return ($started->last() ?? $details->first())?->frequency;
    }
}
