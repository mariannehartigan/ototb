<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Income;

class AddTithesService
{
    public function addTithes(Carbon $date, array $expenses): array {

        $expenses = $this->assignExcessTithe($date, $expenses);

        return $expenses;
    }


    private function assignExcessTithe(Carbon $date, array $expenses): array {

        $totalIncome = Income::where('user_id', Auth::id())
            ->whereBetween('date', [
                $date->copy()->startOfMonth(),
                $date->copy()->endOfMonth()
            ])
            ->sum('amount');

        $requiredTithe = round($totalIncome * 0.1, 2);

        $totalTithe = 0;
        $totalBudgetTithe = 0;
        $individualTithes = [];

        foreach ($expenses as $index => $expense) {

            $expenses[$index]['excess_tithe'] = false;

            if ($expense['tithe'] ?? false) {

                // Individual tithe expenses.

                $totalTithe += (float) $expense['amount'];

                $individualTithes[] = [
                    'index' => $index,
                    'amount' => (float) $expense['amount'],
                    'date' => $expense['date'],
                ];

            } else {

                // Tithes contained within combined budgets.

                $budgetTithe = (float) (
                    $expense['sum_of_tithe_items'] ?? 0
                );

                $totalBudgetTithe += $budgetTithe;
                $totalTithe += $budgetTithe;
            }
        }

        // Calculate how much tithe is still required after accounting for combined budget tithes.

        $remainingRequiredTithe = max(0, round($requiredTithe - $totalBudgetTithe, 2));

        // If total tithes are insufficient, none are excess.

        if (round($totalTithe, 2) < $requiredTithe) {
            return $expenses;
        }

        // Sort individual tithes chronologically.

        usort($individualTithes, function ($a, $b) {
            return strcmp($a['date'], $b['date'])
                ?: ($a['index'] <=> $b['index']);
        });

        // Find the best combination of individual tithes.

        $selectedIndexes = $this->findBestTitheCombination(
            $individualTithes,
            $remainingRequiredTithe
        );

        // Mark individual tithes that were not selected as excess tithes.

        foreach ($individualTithes as $tithe) {

            $expenses[$tithe['index']]['excess_tithe'] =
                !in_array(
                    $tithe['index'],
                    $selectedIndexes,
                    true
                );
        }

        return $expenses;
    }


    private function findBestTitheCombination(array $individualTithes, float $requiredAmount): array {

        // If budget tithes already meet the requirement, all individual tithes are excess.

        if ($requiredAmount <= 0) {
            return [];
        }

        // Convert dollars to cents to avoid floating-point comparison problems.

        $requiredCents = (int) round($requiredAmount * 100);

        $bestTotal = PHP_INT_MAX;
        $bestCombination = [];

        $numberOfTithes = count($individualTithes);

        $search = function (
            int $position,
            int $currentTotal,
            array $selectedIndexes
        ) use (
            &$search,
            &$bestTotal,
            &$bestCombination,
            $individualTithes,
            $numberOfTithes,
            $requiredCents
        ) {

            // Check whether this combination meets
            // the required tithe amount.

            if ($currentTotal >= $requiredCents) {

                if ($currentTotal < $bestTotal) {

                    $bestTotal = $currentTotal;
                    $bestCombination = $selectedIndexes;
                }

                return;
            }

            // Stop if there are no more tithes to consider.

            if ($position >= $numberOfTithes) {
                return;
            }

            $tithe = $individualTithes[$position];

            $amountCents = (int) round(
                $tithe['amount'] * 100
            );

            // OPTION 1:
            // Include this tithe in the combination.

            $newSelectedIndexes = $selectedIndexes;
            $newSelectedIndexes[] = $tithe['index'];

            $search(
                $position + 1,
                $currentTotal + $amountCents,
                $newSelectedIndexes
            );

            // OPTION 2:
            // Do not include this tithe.

            $search(
                $position + 1,
                $currentTotal,
                $selectedIndexes
            );
        };

        $search(0, 0, []);

        return $bestCombination;
    }
}
