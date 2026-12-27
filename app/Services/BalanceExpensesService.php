<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\Income;
use App\Models\Setting;

class BalanceExpensesService
{
    // When "Split expenses" is on in settings, splits expenses across incomes
    // so each income's Remaining is as even as possible (same share of its amount).
    //
    // - Runs after InitialExpenseAssignmentService, starting from its whole-expense assignment.
    // - A piece can only go to an income that comes in on or before the expense's due date.
    // - No piece is smaller than the "Minimum split amount" setting (if set).
    // - Automatic Tithes, budgets and expenses paid from last month's income are not split.
    // - Each piece becomes its own expense (same description and due date),
    //   and pieces of the same expense share a 'split_group'.
    public function balanceExpenses(Carbon $date, array $expenses): array {

        $setting = Setting::where('account_id', activeAccountId())->first();

        if (!$setting?->split_expenses) {
            return $expenses;
        }

        $minimum = max(1, $this->toCents($setting->split_expenses_minimum ?? 0));

        $monthStart = $date->copy()->startOfMonth();

        $incomes = Income::where('account_id', activeAccountId())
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

        if (count($incomes) < 2) {
            return $expenses;
        }

        $incomeKeyById = array_flip(array_column($incomes, 'id'));
        $loads = array_fill_keys(array_keys($incomes), 0);

        // $pieces[expense index][income key] = cents
        $pieces = [];
        $eligible = [];

        foreach ($expenses as $index => $expense) {

            $incomeKey = $incomeKeyById[$expense['income_id'] ?? null] ?? null;

            if ($incomeKey === null) {
                continue; // not on one of this month's incomes (e.g. paid from last month)
            }

            $cents = $this->toCents($expense['amount'] ?? 0);
            $loads[$incomeKey] += $cents;

            if (
                ($expense['automatically_generated_tithe'] ?? false) ||
                // Budgets stay on the income nearest before them (InitialExpenseAssignmentService).
                isset($expense['budget_frequency']) ||
                ($expense['fund_from_previous_month'] ?? false) ||
                ($expense['already_saved'] ?? false) ||
                $cents <= 0
            ) {
                continue; // fixed: counts toward the load but isn't moved
            }

            $pieces[$index] = [$incomeKey => $cents];

            $eligible[$index] = array_keys(array_filter(
                $incomes,
                fn ($income) => $income['date'] <= $expense['date']
            ));
        }

        // Cost of an income's load: minimizing the sum of load² / income
        // makes every income's load / income as equal as possible.
        $cost = fn (int $key, float $load) => ($load * $load) / $incomes[$key]['cents'];

        // Moving $x cents from income $from to income $to: change in total cost.
        $delta = function (int $from, int $to, int $x) use (&$loads, $cost) {
            return $cost($from, $loads[$from] - $x) - $cost($from, $loads[$from])
                + $cost($to, $loads[$to] + $x) - $cost($to, $loads[$to]);
        };

        // Repeatedly make the single move that evens things out the most,
        // until no move helps.
        for ($iteration = 0; $iteration < 5000; $iteration++) {

            $best = null;
            $bestDelta = -0.5; // must improve by at least a little (in cost units)

            foreach ($pieces as $index => $expensePieces) {

                foreach ($expensePieces as $from => $pieceCents) {

                    foreach ($eligible[$index] as $to) {

                        if ($to === $from) {
                            continue;
                        }

                        // Amount that would make the two incomes' shares equal.
                        $ideal = (int) round(
                            ($loads[$from] * $incomes[$to]['cents'] - $loads[$to] * $incomes[$from]['cents'])
                            / ($incomes[$from]['cents'] + $incomes[$to]['cents'])
                        );

                        if ($ideal <= 0) {
                            continue;
                        }

                        $existingOnTarget = $expensePieces[$to] ?? 0;

                        foreach ($this->candidateAmounts($ideal, $pieceCents, $existingOnTarget, $minimum) as $x) {

                            $change = $delta($from, $to, $x);

                            if ($change < $bestDelta) {
                                $bestDelta = $change;
                                $best = [$index, $from, $to, $x];
                            }
                        }
                    }
                }
            }

            if ($best === null) {
                break;
            }

            [$index, $from, $to, $x] = $best;

            $pieces[$index][$from] -= $x;
            $pieces[$index][$to] = ($pieces[$index][$to] ?? 0) + $x;
            $loads[$from] -= $x;
            $loads[$to] += $x;

            if ($pieces[$index][$from] === 0) {
                unset($pieces[$index][$from]);
            }
        }

        // Rebuild the expenses list, one entry per piece.
        $result = [];

        foreach ($expenses as $index => $expense) {

            if (!isset($pieces[$index]) || count($pieces[$index]) === 1) {

                if (isset($pieces[$index])) {
                    $expense['income_id'] = $incomes[array_key_first($pieces[$index])]['id'];
                }

                $result[] = $expense;
                continue;
            }

            $splitGroup = (string) Str::uuid();

            ksort($pieces[$index]); // earliest income first

            foreach ($pieces[$index] as $incomeKey => $cents) {
                $piece = $expense;
                $piece['amount'] = $cents / 100;
                $piece['income_id'] = $incomes[$incomeKey]['id'];
                $piece['split_group'] = $splitGroup;
                $result[] = $piece;
            }
        }

        return $result;
    }


    // Amounts worth trying when moving part of a piece, keeping every piece
    // either gone or at least the minimum:
    // the ideal amount, the whole piece, or as much as possible while leaving the minimum behind.
    private function candidateAmounts(int $ideal, int $pieceCents, int $existingOnTarget, int $minimum): array {

        $candidates = [];

        foreach ([$ideal, $pieceCents, $pieceCents - $minimum, $minimum] as $x) {

            if ($x <= 0 || $x > $pieceCents) {
                continue;
            }

            $leftBehind = $pieceCents - $x;
            $newOnTarget = $existingOnTarget + $x;

            if (($leftBehind === 0 || $leftBehind >= $minimum) && $newOnTarget >= $minimum) {
                $candidates[$x] = $x;
            }
        }

        // If the ideal amount isn't allowed, try the nearest allowed amount around it.
        if (!isset($candidates[$ideal]) && $ideal < $pieceCents) {
            $nearest = max($ideal, $minimum - $existingOnTarget);
            if ($nearest > 0 && $nearest <= $pieceCents - $minimum) {
                $candidates[$nearest] = $nearest;
            }
        }

        return array_values($candidates);
    }


    private function toCents($amount): int {
        return (int) round(((float) $amount) * 100);
    }
}
