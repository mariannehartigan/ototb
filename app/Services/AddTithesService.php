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
    // - Only when the Tithe setting is on, and then from every income or only
    //   the incomes with 'tithe' set (the "tithe from" setting).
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
                'account_id' => activeAccountId(),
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


    // This month's incomes marked tithe, when tithe is on in settings.
    private function getTitheIncomes(Carbon $monthStart): array {

        $setting = Setting::where('account_id', activeAccountId())->first();

        // The Tithe checkbox on the Settings tab turns automatic tithes on or off.
        if (!$setting?->tithe) {
            return [];
        }

        return Income::where('account_id', activeAccountId())
            // "Tithe from selected incomes": only the ones marked tithe.
            ->when(!$setting->tithe_all_incomes, fn ($query) => $query->where('tithe', true))
            ->where('amount', '>', 0)
            ->whereBetween('date', [
                $monthStart->toDateString(),
                $monthStart->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'amount'])
            ->map(fn ($income) => [
                'id' => $income->id,
                'date' => Carbon::parse($income->date)->toDateString(),
                'cents' => $this->toCents($income->amount),
            ])
            ->values()
            ->all();
    }


    private function toCents($amount): int {
        return (int) round(((float) $amount) * 100);
    }
}
