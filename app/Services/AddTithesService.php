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
    // - Each income's tithe starts at 10% of it. Together they come to 10% of
    //   all tithe incomes for the month.
    // - Each Tithe is assigned to its own income.
    // - Expenses already marked tithe (bills, budget items, tithe items inside
    //   weekly budgets) count toward that 10%: settleTithes takes them off,
    //   once every expense has its income.
    public function addTithes(Carbon $date, array $expenses): array {

        $monthStart = $date->copy()->startOfMonth();

        $titheIncomes = $this->getTitheIncomes($monthStart);

        if (empty($titheIncomes)) {
            return $expenses;
        }

        $shares = self::shares(array_column($titheIncomes, 'cents'));

        foreach ($titheIncomes as $key => $income) {

            $expenses[] = [
                'description' => 'Tithe',
                'amount' => $shares[$key] / 100,
                // The full 10% share, before tithe expenses are taken off.
                'tithe_share_cents' => $shares[$key],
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


    // Sets each automatic Tithe's amount: its 10% share, less the tithe
    // expenses taken off it (see distribute), less what's already been paid
    // of it. $final: a Tithe left at nothing is taken out (before that it's
    // kept, at nothing, so it can be settled again after the balancing).
    public function settleTithes(Carbon $date, array $expenses, bool $final): array {

        $monthStart = $date->copy()->startOfMonth();
        $titheIncomes = $this->getTitheIncomes($monthStart);

        if (empty($titheIncomes)) {
            return $expenses;
        }

        $position = array_flip(array_column($titheIncomes, 'id'));
        $shares = self::shares(array_column($titheIncomes, 'cents'));
        $incomeDates = $this->incomeDates($monthStart);

        $items = [];
        $paid = array_fill_keys(array_keys($titheIncomes), 0);

        foreach ($expenses as $expense) {

            if ($expense['automatically_generated_tithe'] ?? false) {
                // An automatic Tithe paid already: counts as given from its share.
                if (($expense['already_saved'] ?? false) && isset($position[$expense['income_id'] ?? null])) {
                    $paid[$position[$expense['income_id']]] += $this->toCents($expense['amount'] ?? 0);
                }
                continue;
            }

            $cents = self::titheCents($expense);
            if ($cents > 0) {
                $items[] = self::startOf($expense['income_id'] ?? null, $position, $titheIncomes, $incomeDates) + ['cents' => $cents];
            }
        }

        [$left] = self::distribute($shares, $items);

        foreach ($expenses as $index => $expense) {

            if (!($expense['automatically_generated_tithe'] ?? false) || ($expense['already_saved'] ?? false)) {
                continue;
            }

            $key = $position[$expense['income_id'] ?? null] ?? null;
            if ($key === null) {
                continue;
            }

            $cents = max(0, $left[$key] - $paid[$key]);
            // (Paid already counted once: not again if settled a second time.)
            $paid[$key] = 0;

            if ($final && $cents <= 0) {
                unset($expenses[$index]);
            } else {
                $expenses[$index]['amount'] = $cents / 100;
            }
        }

        return array_values($expenses);
    }


    // 10% of each income (in cents), so the pieces add up to exactly 10% of
    // them all (leftover cents from rounding go to the earliest).
    public static function shares(array $incomeCents): array {

        $shares = array_map(fn ($cents) => intdiv($cents, 10), $incomeCents);
        $leftover = (int) round(array_sum($incomeCents) * 0.1) - array_sum($shares);

        foreach (array_keys($shares) as $key) {
            if ($leftover <= 0) {
                break;
            }
            $shares[$key]++;
            $leftover--;
        }

        return $shares;
    }


    // What of an expense is tithe, in cents: all of a bill or budget item
    // marked tithe; the tithe items' part of a weekly budget.
    public static function titheCents(array $expense): int {

        $amount = (float) ($expense['amount'] ?? 0);

        if ($expense['tithe'] ?? false) {
            return (int) round($amount * 100);
        }

        return (int) round($amount * (float) ($expense['tithe_ratio'] ?? 0) * 100);
    }


    // Where a tithe expense starts taking off: its own income's Tithe ('own'),
    // or, on an income with no Tithe, the next Tithe after it (none: after
    // the last; not this month's income: the first).
    // $titheIncomes: [['id', 'date'], ...] in date order; $incomeDates: income id => date.
    public static function startOf($incomeId, array $position, array $titheIncomes, array $incomeDates): array {

        if (isset($position[$incomeId])) {
            return ['start' => $position[$incomeId], 'own' => true];
        }

        $date = $incomeDates[$incomeId] ?? null;
        if ($date === null) {
            return ['start' => 0, 'own' => false];
        }

        foreach ($titheIncomes as $key => $income) {
            if ($income['date'] > $date) {
                return ['start' => $key, 'own' => false];
            }
        }

        return ['start' => count($titheIncomes), 'own' => false];
    }


    // Takes tithe expenses off the Tithes ($shares: each Tithe's cents, in
    // date order). Each expense comes off its own income's Tithe first; what
    // doesn't fit there comes off the next Tithes down (later), then, when
    // there are none left below, the ones above (earlier), nearest first.
    // $items: [['start', 'own', 'cents'], ...] (see startOf).
    // Gives [what's left of each Tithe, taken[item][tithe] = cents].
    public static function distribute(array $shares, array $items): array {

        $left = $shares;
        $taken = [];
        $remaining = array_column($items, 'cents');
        $count = count($shares);

        $take = function (int $item, int $key) use (&$left, &$taken, &$remaining) {
            $cents = min($left[$key], $remaining[$item]);
            if ($cents <= 0) {
                return;
            }
            $left[$key] -= $cents;
            $remaining[$item] -= $cents;
            $taken[$item][$key] = ($taken[$item][$key] ?? 0) + $cents;
        };

        // Each one off its own income's Tithe.
        foreach ($items as $item => $data) {
            if ($data['own']) {
                $take($item, $data['start']);
            }
        }

        // What's left over: down, then up (earliest incomes' leftovers first).
        $order = array_keys($items);
        usort($order, fn ($a, $b) => $items[$a]['start'] <=> $items[$b]['start'] ?: $a <=> $b);

        foreach ($order as $item) {
            $start = $items[$item]['start'];
            $first = $items[$item]['own'] ? $start + 1 : $start;

            for ($key = $first; $key < $count && $remaining[$item] > 0; $key++) {
                $take($item, $key);
            }
            for ($key = min($start, $count) - 1; $key >= 0 && $remaining[$item] > 0; $key--) {
                $take($item, $key);
            }
        }

        return [$left, $taken];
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


    // This month's incomes (all of them): id => date.
    private function incomeDates(Carbon $monthStart): array {

        return Income::where('account_id', activeAccountId())
            ->whereBetween('date', [
                $monthStart->toDateString(),
                $monthStart->copy()->endOfMonth()->toDateString(),
            ])
            ->get(['id', 'date'])
            ->mapWithKeys(fn ($income) => [$income->id => Carbon::parse($income->date)->toDateString()])
            ->all();
    }


    private function toCents($amount): int {
        return (int) round(((float) $amount) * 100);
    }
}
