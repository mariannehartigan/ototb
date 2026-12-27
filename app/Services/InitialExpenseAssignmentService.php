<?php

namespace App\Services;

use App\Models\Income;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class InitialExpenseAssignmentService
{
    // Assigns each expense an income_id.
    //
    // - An expense can only be paid by an income that comes in on or before its due date.
    // - Expenses are spread so each income carries the same share of its own amount
    //   (as close as possible, since an expense can't be split between incomes).
    // - Expenses flagged 'fund_from_previous_month', or with no income on or before
    //   their due date, are assigned to the last income of the previous month.
    // - Expenses that already have an income_id (the automatic Tithes from
    //   AddTithesService) keep it, and count toward that income's share.
    // - Budget lines go on the income nearest before their date that still
    //   has room in its share (none has: the nearest), and stay there. Weekly
    //   budgets pick first, then monthly, quarterly, yearly and one-time ones.
    //   The bills are then spread around them.
    public function initialExpenseAssignment(Carbon $date, array $expenses): array {

        $monthStart = $date->copy()->startOfMonth();

        $incomes = $this->getIncomes($monthStart, $monthStart->copy()->endOfMonth());

        $previousMonthIncomes = $this->getIncomes(
            $monthStart->copy()->subMonthNoOverflow(),
            $monthStart->copy()->subDay()
        );
        $previousMonthIncomeId = end($previousMonthIncomes)['id'] ?? null;

        // FIRST: tithe expenses. SECOND: everything else.
        // Within each group, earliest due date first (fewest incomes to choose from),
        // then largest amount first.
        $isTithe = fn ($expense) => (bool) ($expense['tithe'] ?? false);

        $order = array_keys($expenses);

        usort($order, function ($a, $b) use ($expenses, $isTithe) {
            return ($isTithe($expenses[$b]) <=> $isTithe($expenses[$a]))
                ?: strcmp($expenses[$a]['date'], $expenses[$b]['date'])
                ?: ($this->toCents($expenses[$b]['amount'] ?? 0) <=> $this->toCents($expenses[$a]['amount'] ?? 0))
                ?: ($a <=> $b);
        });

        $incomeKeyById = array_flip(array_column($incomes, 'id'));

        // Which incomes each expense is allowed to use.
        $eligible = [];
        $toBalance = [];
        $preAssigned = []; // expense index => income key

        foreach ($order as $index) {

            $expense = $expenses[$index];

            // Already assigned (automatic Tithe): leave it, but count its load.
            if (!empty($expense['income_id'])) {
                if (isset($incomeKeyById[$expense['income_id']])) {
                    $preAssigned[$index] = $incomeKeyById[$expense['income_id']];
                }
                continue;
            }

            $eligible[$index] = array_keys(array_filter(
                $incomes,
                fn ($income) => $income['date'] <= $expense['date']
            ));

            if (($expense['fund_from_previous_month'] ?? false) || empty($eligible[$index])) {
                $expenses[$index]['income_id'] = $previousMonthIncomeId;
                continue;
            }

            $toBalance[] = $index;
        }

        if (empty($toBalance)) {
            return $expenses;
        }

        // Each income's fair share: ratio of total expenses to total income, times its amount.
        $cents = [];
        foreach ($toBalance as $index) {
            $cents[$index] = $this->toCents($expenses[$index]['amount'] ?? 0);
        }

        $loads = array_fill_keys(array_keys($incomes), 0);

        foreach ($preAssigned as $index => $incomeKey) {
            $loads[$incomeKey] += $this->toCents($expenses[$index]['amount'] ?? 0);
        }

        $totalIncome = array_sum(array_column($incomes, 'cents'));
        $ratio = (array_sum($cents) + array_sum($loads)) / $totalIncome;

        $targets = array_map(fn ($income) => $ratio * $income['cents'], $incomes);

        // How far an income is from its fair share. Divided by the income's amount
        // so being $50 over on a small income counts more than on a large one.
        $cost = fn (int $incomeKey, float $load) =>
            (($load - $targets[$incomeKey]) ** 2) / $incomes[$incomeKey]['cents'];

        // Cost change from moving $amount from income $from to income $to.
        // (A regular closure with &$loads, so it always sees the current loads.)
        $moveDelta = function (int $from, int $to, int $amount) use (&$loads, $cost) {
            return $cost($from, $loads[$from] - $amount) - $cost($from, $loads[$from])
                + $cost($to, $loads[$to] + $amount) - $cost($to, $loads[$to]);
        };

        // BUDGETS: each on the nearest income before it with room, weekly ones
        // first. Then they're fixed, like the Tithes.
        $assigned = [];
        $rank = ['weekly' => 0, 'monthly' => 1, 'quarterly' => 2, 'yearly' => 3, 'onetime' => 4];
        $budgets = array_values(array_filter($toBalance, fn ($index) => isset($expenses[$index]['budget_frequency'])));

        usort($budgets, fn ($a, $b) =>
            ($rank[$expenses[$a]['budget_frequency']] ?? 5) <=> ($rank[$expenses[$b]['budget_frequency']] ?? 5)
            ?: strcmp($expenses[$a]['date'], $expenses[$b]['date'])
            ?: $cents[$b] <=> $cents[$a]
            ?: $a <=> $b);

        foreach ($budgets as $index) {
            $nearestFirst = array_reverse($eligible[$index]);
            $best = $nearestFirst[0];
            foreach ($nearestFirst as $incomeKey) {
                if ($loads[$incomeKey] + $cents[$index] <= $targets[$incomeKey] + 0.5) {
                    $best = $incomeKey;
                    break;
                }
            }
            $assigned[$index] = $best;
            $loads[$best] += $cents[$index];
        }

        $toBalance = array_values(array_diff($toBalance, $budgets));

        // INITIAL PLACEMENT: put each bill on the eligible income it fits best.
        foreach ($toBalance as $index) {

            $best = null;
            $bestIncrease = INF;

            foreach ($eligible[$index] as $incomeKey) {

                $increase = $cost($incomeKey, $loads[$incomeKey] + $cents[$index])
                    - $cost($incomeKey, $loads[$incomeKey]);

                if ($increase < $bestIncrease - 1e-9) {
                    $bestIncrease = $increase;
                    $best = $incomeKey;
                }
            }

            $assigned[$index] = $best;
            $loads[$best] += $cents[$index];
        }

        // IMPROVEMENT: move single expenses, or swap pairs, while that evens things out.
        for ($pass = 0; $pass < 50; $pass++) {

            $improved = false;

            // Move one expense to another income.
            foreach ($toBalance as $index) {

                $from = $assigned[$index];

                foreach ($eligible[$index] as $to) {

                    if ($to === $from) {
                        continue;
                    }

                    if ($moveDelta($from, $to, $cents[$index]) < -1e-9) {
                        $loads[$from] -= $cents[$index];
                        $loads[$to] += $cents[$index];
                        $assigned[$index] = $from = $to;
                        $improved = true;
                    }
                }
            }

            // Swap two expenses between their incomes.
            $count = count($toBalance);

            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {

                    $a = $toBalance[$i];
                    $b = $toBalance[$j];
                    $incomeA = $assigned[$a];
                    $incomeB = $assigned[$b];

                    if (
                        $incomeA === $incomeB ||
                        $cents[$a] === $cents[$b] ||
                        !in_array($incomeB, $eligible[$a], true) ||
                        !in_array($incomeA, $eligible[$b], true)
                    ) {
                        continue;
                    }

                    // Net effect: (a - b) moves from income A to income B.
                    if ($moveDelta($incomeA, $incomeB, $cents[$a] - $cents[$b]) < -1e-9) {
                        $loads[$incomeA] += $cents[$b] - $cents[$a];
                        $loads[$incomeB] += $cents[$a] - $cents[$b];
                        $assigned[$a] = $incomeB;
                        $assigned[$b] = $incomeA;
                        $improved = true;
                    }
                }
            }

            if (!$improved) {
                break;
            }
        }

        foreach ($assigned as $index => $incomeKey) {
            $expenses[$index]['income_id'] = $incomes[$incomeKey]['id'];
        }

        return $expenses;
    }


    // Incomes with an amount, in date order, re-indexed from 0.
    private function getIncomes(Carbon $from, Carbon $to): array {

        return Income::where('account_id', activeAccountId())
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->where('amount', '>', 0)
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
