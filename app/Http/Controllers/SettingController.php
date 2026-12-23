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
}
