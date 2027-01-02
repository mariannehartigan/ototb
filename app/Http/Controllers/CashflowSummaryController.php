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

    // The Budget tab, across the bottom: Amount available for budget, in a
    // month (this one to start), for a budget kept in cash, where money's
    // there only once a pay has come in. Each day a pay comes in: the pay
    // (all of that day's), less its tithe and the bills the Plan pays from
    // it (some paid ahead for next month, some split across pays), is
    // what's there to budget then; and the month's total. A month the Plan
    // isn't made for yet: worked out from Income & Expenses instead, as the
    // Plan would (each bill from the last pay before it; one due before the
    // month's first pay paid ahead by last month's, and next month's due
    // before its first pay paid ahead by this month's last), and marked
    // estimated.
    public function available(Request $request, GetIncomesService $incomes, GenerateBillsService $bills)
    {
        abort_unless(activeAccountId(), 403);
        // From a month (this one to start), so many months (8 to start; up
        // to ten years).
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);
        $month = isset($validated['month'])
            ? Carbon::createFromFormat('Y-m-d', $validated['month'] . '-01')->startOfDay()
            : Carbon::today()->startOfMonth();
        $count = (int) ($validated['months'] ?? 8);

        $setting = Setting::where('account_id', activeAccountId())->first();
        $tithing = (bool) $setting?->tithe;
        $titheAll = (bool) $setting?->tithe_all_incomes;

        $months = [];
        for ($i = 0; $i < $count; $i++) {
            $months[] = $this->availableIn($month->copy()->addMonthsNoOverflow($i), $incomes, $bills, $tithing, $titheAll);
        }

        return response()->json(['tithing' => $tithing, 'months' => $months]);
    }

    // One month's amount available for budget: each day a pay comes in, and
    // the total. As the Plan has it; a month it isn't made for yet,
    // estimated from Income & Expenses.
    private function availableIn(Carbon $month, GetIncomesService $incomes, GenerateBillsService $bills, bool $tithing, bool $titheAll): array
    {
        $fromPlan = $this->availableFromPlan($month);
        if ($fromPlan !== null) {
            return ['month' => $month->format('Y-m'), 'estimated' => false] + $fromPlan;
        }

        $in = $incomes->getIncomes($month->copy());
        $due = $bills->billsDueIn($month->copy());
        // (As the Plan does: a bill due before the month's first pay is paid
        // ahead by last month's pays; next month's due before next month's
        // first pay, by this month's.)
        $firstPay = $in ? min(array_column($in, 'date')) : null;
        if ($firstPay) {
            $due = array_values(array_filter($due, fn ($bill) => $bill['date'] >= $firstPay));
            $next = $month->copy()->addMonthNoOverflow();
            $nextPays = array_column($incomes->getIncomes($next->copy()), 'date');
            $nextFirst = $nextPays ? min($nextPays) : null;
            foreach ($bills->billsDueIn($next->copy()) as $bill) {
                if ($nextFirst === null || $bill['date'] < $nextFirst) $due[] = $bill;
            }
        }
        usort($due, fn ($a, $b) => strcmp($a['date'], $b['date']));

        // Each day a pay comes in, in date order.
        $days = [];
        foreach ($in as $income) {
            $cents = (int) round(((float) $income['amount']) * 100);
            $day = &$days[$income['date']];
            $day ??= ['date' => $income['date'], 'incomes' => [], 'income' => 0, 'titheFrom' => 0, 'bills' => []];
            $day['incomes'][] = ['name' => $income['description'] ?? '', 'amount' => $cents / 100];
            $day['income'] += $cents;
            if ($tithing && ($titheAll || $income['tithe'])) $day['titheFrom'] += $cents;
            unset($day);
        }
        ksort($days);
        $dates = array_keys($days);

        // Each bill under the last pay on or before its day (before the
        // first: the first). No pay this month: none to budget.
        foreach ($due as $bill) {
            if (! $dates) break;
            $at = $dates[0];
            foreach ($dates as $date) {
                if ($date <= $bill['date']) $at = $date;
            }
            $days[$at]['bills'][] = [
                'date' => $bill['date'],
                'name' => $bill['description'] ?? '',
                'amount' => ((int) round(((float) $bill['amount']) * 100)) / 100,
            ];
        }

        $list = [];
        $total = 0;
        foreach ($days as $day) {
            $billed = (int) round(array_sum(array_map(fn ($bill) => $bill['amount'] * 100, $day['bills'])));
            $tithe = (int) round($day['titheFrom'] / 10);
            $left = $day['income'] - $billed - $tithe;
            $total += $left;
            $list[] = [
                'date' => $day['date'],
                'incomes' => $day['incomes'],
                'income' => $day['income'] / 100,
                'bills' => $day['bills'],
                'billed' => $billed / 100,
                'tithe' => $tithe / 100,
                'available' => $left / 100,
            ];
        }

        // (Bills with no pay in the month to come from.)
        $unpaid = $dates ? 0 : (int) round(array_sum(array_map(fn ($bill) => ((float) $bill['amount']) * 100, $due)));

        return [
            'month' => $month->format('Y-m'),
            'estimated' => true,
            'days' => $list,
            'total' => ($total - $unpaid) / 100,
        ];
    }

    // The month's pays in the Plan, each day's with the tithe and bills
    // the Plan pays from them (not the budgets it puts money into: that's
    // what's being worked out). Null: the Plan has no pays that month.
    private function availableFromPlan(Carbon $month): ?array
    {
        $pays = \App\Models\Income::where('account_id', activeAccountId())
            ->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')->orderBy('id')
            ->get(['id', 'date', 'description', 'amount']);
        if ($pays->isEmpty()) {
            return null;
        }
        $spent = \App\Models\Expense::where('account_id', activeAccountId())
            ->whereIn('income_id', $pays->pluck('id'))
            ->orderBy('date')->orderBy('position')->orderBy('id')
            ->get(['income_id', 'date', 'description', 'amount', 'tithe', 'planned_budget_id', 'is_weekly_budget'])
            ->groupBy('income_id');

        $cents = fn ($amount) => (int) round(((float) $amount) * 100);
        $days = [];
        foreach ($pays as $pay) {
            $date = Carbon::parse($pay->date)->toDateString();
            $day = &$days[$date];
            $day ??= ['date' => $date, 'incomes' => [], 'income' => 0, 'tithe' => 0, 'bills' => []];
            $day['incomes'][] = ['name' => $pay->description ?? '', 'amount' => $cents($pay->amount) / 100];
            $day['income'] += $cents($pay->amount);
            foreach ($spent->get($pay->id, collect()) as $expense) {
                if ($expense->tithe) {
                    $day['tithe'] += $cents($expense->amount);
                } elseif (! $expense->planned_budget_id && ! $expense->is_weekly_budget) {
                    $day['bills'][] = [
                        'date' => Carbon::parse($expense->date)->toDateString(),
                        'name' => $expense->description ?? '',
                        'amount' => $cents($expense->amount) / 100,
                    ];
                }
            }
            unset($day);
        }

        $list = [];
        $total = 0;
        foreach ($days as $day) {
            usort($day['bills'], fn ($a, $b) => strcmp($a['date'], $b['date']));
            $billed = (int) round(array_sum(array_map(fn ($bill) => $bill['amount'] * 100, $day['bills'])));
            $left = $day['income'] - $billed - $day['tithe'];
            $total += $left;
            $list[] = [
                'date' => $day['date'],
                'incomes' => $day['incomes'],
                'income' => $day['income'] / 100,
                'bills' => $day['bills'],
                'billed' => $billed / 100,
                'tithe' => $day['tithe'] / 100,
                'available' => $left / 100,
            ];
        }
        return ['days' => $list, 'total' => $total / 100];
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
