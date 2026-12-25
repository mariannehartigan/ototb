<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Setting;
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

        $today = now()->toDateString();
        $change = $setting->settingChanges()
            ->where(fn ($query) => $query->whereNull('first_date_of_change')->orWhereDate('first_date_of_change', '<=', $today))
            ->orderByDesc('id')
            ->first()
            ?? $setting->settingChanges()->orderByDesc('id')->first();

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
}
