<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GetExpensesService\GenerateBillsService;
use App\Services\GetIncomesService;
use Carbon\Carbon;
use Illuminate\Http\Request;

// Income & Expenses, across the bottom: month by month from this one, the
// income coming in less the bills due (and the tithe, when it's on), as the
// incomes and bills stand, changes that take effect later included. Worked
// out the way the plan is (GetIncomesService, GenerateBillsService), but
// nothing is saved.
class CashflowSummaryController extends Controller
{
    // (Up to 10 years.)
    private const MOST_MONTHS = 120;

    public function index(Request $request, GetIncomesService $incomes, GenerateBillsService $bills)
    {
        abort_unless(activeAccountId(), 403);
        $validated = $request->validate(['months' => ['nullable', 'integer', 'min:1', 'max:' . self::MOST_MONTHS]]);
        $count = $validated['months'] ?? 8;

        $setting = Setting::where('account_id', activeAccountId())->first();
        $tithing = (bool) $setting?->tithe;
        $titheAll = (bool) $setting?->tithe_all_incomes;

        $months = [];
        $month = Carbon::today()->startOfMonth();
        // (Last month's too, to say what's different in this one.)
        $before = $this->items($incomes->getIncomes($month->copy()->subMonthNoOverflow()), 'planned_income_id', 'pay', 'pays')
            + $this->items($bills->billsDueIn($month->copy()->subMonthNoOverflow()), 'planned_expense_id', 'payment', 'payments', true);
        for ($i = 0; $i < $count; $i++, $month->addMonthNoOverflow()) {
            $in = $incomes->getIncomes($month->copy());
            $due = $bills->billsDueIn($month->copy());
            $now = $this->items($in, 'planned_income_id', 'pay', 'pays')
                + $this->items($due, 'planned_expense_id', 'payment', 'payments', true);
            $changes = $this->changes($before, $now);
            $before = $now;

            $income = $this->cents(array_column($in, 'amount'));
            $billed = $this->cents(array_column($due, 'amount'));
            // 10% of the incomes tithed from (all of them, or the ones marked).
            $tithe = $tithing
                ? (int) round($this->cents(array_column(
                    array_filter($in, fn ($item) => $titheAll || $item['tithe']),
                    'amount'
                )) / 10)
                : 0;

            $months[] = [
                'month' => $month->format('Y-m'),
                'income' => $income / 100,
                'bills' => $billed / 100,
                'tithe' => $tithe / 100,
                'left' => ($income - $billed - $tithe) / 100,
                // What's different from the month before, and by how much
                // it changes what's left (the tithe aside).
                'changes' => $changes,
            ];
        }

        return response()->json(['months' => $months, 'tithing' => $tithing]);
    }

    // Each income or bill in a month: its name, how many times it's paid, and
    // each time's amount and all of them (cents). (Keyed by which one it is:
    // two incomes can have the same name.)
    private function items(array $rows, string $idKey, string $one, string $many, bool $bill = false): array
    {
        $items = [];
        foreach ($rows as $row) {
            $key = ($bill ? 'bill:' : 'income:') . $row[$idKey];
            $cents = (int) round(((float) $row['amount']) * 100);
            $items[$key] ??= ['name' => $row['description'] ?? '', 'bill' => $bill, 'one' => $one, 'many' => $many, 'times' => 0, 'each' => $cents, 'cents' => 0];
            $items[$key]['times']++;
            $items[$key]['each'] = $cents;
            $items[$key]['cents'] += $cents;
        }
        return $items;
    }

    // What's different from last month: each income or bill added, gone,
    // paid a different number of times, or with a new amount; and how much
    // it changes what's left (an income up: more; a bill up: less).
    private function changes(array $before, array $now): array
    {
        $changes = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($now))) as $key) {
            $was = $before[$key] ?? null;
            $is = $now[$key] ?? null;
            $difference = ($is['cents'] ?? 0) - ($was['cents'] ?? 0);
            if ($difference === 0) {
                continue;
            }
            $item = $is ?? $was;
            $kind = $item['bill'] ? 'bill' : 'income';
            if (! $was) {
                $what = "new $kind";
            } elseif (! $is) {
                $what = 'none this month';
            } elseif ($was['times'] !== $is['times'] && $was['each'] === $is['each']) {
                $what = $is['times'] . ' ' . ($is['times'] === 1 ? $is['one'] : $is['many']) . ', last month ' . $was['times'];
            } else {
                $what = self::dollars($was['each']) . ' → ' . self::dollars($is['each'])
                    . ($was['times'] !== $is['times'] ? ', ' . $is['times'] . ' ' . ($is['times'] === 1 ? $is['one'] : $is['many']) : '');
            }
            $changes[] = [
                'name' => $item['name'],
                'what' => $what,
                'effect' => ($item['bill'] ? -$difference : $difference) / 100,
            ];
        }
        // (Biggest difference first.)
        usort($changes, fn ($a, $b) => abs($b['effect']) <=> abs($a['effect']));
        return $changes;
    }

    private static function dollars(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }

    // Added up in cents (no bits of a cent left over).
    private function cents(array $amounts): int
    {
        return array_sum(array_map(fn ($amount) => (int) round(((float) $amount) * 100), $amounts));
    }
}
