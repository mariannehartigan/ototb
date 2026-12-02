<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Income;
use App\Models\Setting;

class AddTithesService
{
    // Adds an automatic "Tithe" expense for each tithe income in the month.
    //
    // - Only when 'tithe' is on in the user's settings (as of the income's date),
    //   and only for incomes with 'tithe' set.
    // - Each income's tithe is 10% of it. Together they come to 10% of all tithe
    //   incomes for the month.
    // - Expenses already marked tithe (bills, and tithe items inside budgets) count
    //   toward that 10%. Their total is taken off the earliest incomes' tithes first.
    // - Each Tithe is assigned to its own income.
    public function addTithes(Carbon $date, array $expenses): array {

        $monthStart = $date->copy()->startOfMonth();

        $titheIncomes = $this->getTitheIncomes($monthStart);

        if (empty($titheIncomes)) {
            return $expenses;
        }

        // 10% of all tithe incomes, in cents, split across the incomes so the
        // pieces add up exactly (leftover cents from rounding go to the earliest).
        $totalTitheIncome = array_sum(array_column($titheIncomes, 'cents'));
        $requiredTithe = (int) round($totalTitheIncome * 0.1);

        $tithes = [];
        foreach ($titheIncomes as $key => $income) {
            $tithes[$key] = intdiv($income['cents'], 10);
        }

        $leftover = $requiredTithe - array_sum($tithes);
        foreach (array_keys($tithes) as $key) {
            if ($leftover <= 0) {
                break;
            }
            $tithes[$key]++;
            $leftover--;
        }

        // Take expenses already marked tithe off the earliest tithes first.
        $existingTithe = $this->sumExistingTithe($expenses);

        foreach ($tithes as $key => $amount) {
            $taken = min($amount, $existingTithe);
            $tithes[$key] -= $taken;
            $existingTithe -= $taken;
        }

        foreach ($titheIncomes as $key => $income) {

            if ($tithes[$key] <= 0) {
                continue;
            }

            $expenses[] = [
                'description' => 'Tithe',
                'amount' => $tithes[$key] / 100,
                'date' => $income['date'],
                'month_year' => $monthStart->toDateString(),
                'manual_or_automatic' => null,
                'account_taken_from' => null,
                'notes' => null,
                'tithe' => true,
                'automatically_generated_tithe' => true,
                'income_id' => $income['id'],
                'is_weekly_budget' => false,
                'user_id' => Auth::id(),
            ];
        }

        usort($expenses, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        return $expenses;
    }


    // Tithe-marked expenses in this month's plan, in cents.
    private function sumExistingTithe(array $expenses): int {

        $total = 0;

        foreach ($expenses as $expense) {

            if ($expense['tithe'] ?? false) {
                // Individual tithe expense (bill or tithe budget).
                $total += $this->toCents($expense['amount'] ?? 0);
            } else {
                // Tithe items inside a combined weekly budget.
                $total += $this->toCents($expense['sum_of_tithe_items'] ?? 0);
            }
        }

        return $total;
    }


    // This month's incomes marked tithe, on dates when tithe is on in settings.
    private function getTitheIncomes(Carbon $monthStart): array {

        $setting = Setting::with(['settingChanges' => function ($query) {
            $query->orderBy('id');
        }])
            ->where('user_id', Auth::id())
            ->first();

        if (!$setting) {
            return [];
        }

        return Income::where('user_id', Auth::id())
            ->where('tithe', true)
            ->where('amount', '>', 0)
            ->whereBetween('date', [
                $monthStart->toDateString(),
                $monthStart->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'amount'])
            ->filter(fn ($income) =>
                $this->activeSettingChange($setting->settingChanges, Carbon::parse($income->date))?->tithe
            )
            ->map(fn ($income) => [
                'id' => $income->id,
                'date' => Carbon::parse($income->date)->toDateString(),
                'cents' => $this->toCents($income->amount),
            ])
            ->values()
            ->all();
    }


    // The settings change in effect on $date (same rules GenerateBudgetsService uses).
    private function activeSettingChange($changes, Carbon $date) {

        foreach ($changes as $index => $change) {

            $nextChange = $changes->get($index + 1);

            if (
                $nextChange?->last_date_before_change &&
                $date->gt(Carbon::parse($nextChange->last_date_before_change))
            ) {
                continue;
            }

            if (
                $change->first_date_of_change &&
                $date->lt(Carbon::parse($change->first_date_of_change))
            ) {
                continue;
            }

            return $change;
        }

        return null;
    }


    private function toCents($amount): int {
        return (int) round(((float) $amount) * 100);
    }
}
