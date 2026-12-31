<?php

namespace App\Http\Controllers;

use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Models\Expense;
use App\Models\PlannedExpense;
use App\Models\Income;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// The Graphs tab's data (for looking at: read-only accounts too).
class GraphController extends Controller
{
    // Month by month, from the account's first balance to this month:
    //  - start / end: what the family has at the start and end of the month:
    //    every bank (debit) account, minus what's owed on every credit
    //    account (each account's balance as of that day),
    //  - income: the pays received that month,
    //  - spending: start + income - end (what went out),
    //  - net: end - start (the same as income - spending): above 0, the
    //    month came out ahead.
    // This month: up to today (so_far).
    public function net()
    {
        $accounts = DebitCreditAccount::with('balances')
            ->where('account_id', activeAccountId())
            ->get();

        // Each account's balances in order (no date: before the dated ones).
        $entries = $accounts->map(fn ($account) => [
            'sign' => $account->type === 'credit' ? -1 : 1,
            'balances' => $account->balances
                ->sortBy(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
                ->map(fn ($entry) => ['date' => $entry->date?->toDateString() ?? '0000-00-00', 'amount' => (float) $entry->amount])
                ->values(),
        ])->filter(fn ($account) => $account['balances']->isNotEmpty())->values();

        $firstDate = $entries->flatMap(fn ($account) => $account['balances']->pluck('date'))
            ->reject(fn ($date) => $date === '0000-00-00')
            ->min();
        if ($entries->isEmpty() || ! $firstDate) {
            return response()->json([]);
        }

        // What there is as of the end of $day. (An account added later counts
        // from the start with its first balance, so adding one isn't a jump.)
        $worthOn = function (string $day) use ($entries): float {
            $total = 0;
            foreach ($entries as $account) {
                $latest = $account['balances']->last(fn ($entry) => $entry['date'] <= $day) ?? $account['balances']->first();
                $total += $account['sign'] * $latest['amount'];
            }
            return $total;
        };

        $incomes = Income::where('account_id', activeAccountId())
            ->where('received', true)
            ->whereDate('date', '>=', Carbon::parse($firstDate)->startOfMonth())
            ->whereDate('date', '<=', today())
            ->get(['date', 'amount'])
            ->groupBy(fn ($income) => $income->date->format('Y-m'))
            ->map(fn ($month) => $month->sum(fn ($income) => (float) $income->amount));

        $months = [];
        $today = Carbon::today();
        for ($month = Carbon::parse($firstDate)->startOfMonth(); $month->lte($today); $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m');
            $soFar = $month->isSameMonth($today);
            // The first month starts with the first balances.
            $start = $months ? end($months)['end'] : $worthOn('0000-00-00');
            $end = $worthOn(($soFar ? $today : $month->copy()->endOfMonth())->toDateString());
            $income = round($incomes[$key] ?? 0, 2);

            $months[] = [
                'month' => $key,
                'start' => round($start, 2),
                'end' => round($end, 2),
                'income' => $income,
                'spending' => round($start + $income - $end, 2),
                'net' => round($end - $start, 2),
                'so_far' => $soFar,
            ];
        }

        return response()->json($months);
    }

    // What was spent, item by item and month by month (the Graphs tab's pie):
    //  - bills: each bill's payments ticked paid (by their month),
    //  - budgets: what was spent on each budget on Reconcile Expense, tax
    //    included (by the receipt's date), and each time a budget's amount
    //    was typed lower on the Plan tab (by the change's date). (Money only
    //    put into a budget isn't spending until it's spent, so typing an
    //    amount higher doesn't count.)
    // [{ key, category: 'bills'|'budgets', name, months: { 'YYYY-MM': amount } }]
    public function spending()
    {
        $accountId = activeAccountId();
        $items = [];

        $bills = Expense::where('expenses.account_id', $accountId)
            ->where('paid', true)
            ->join('planned_expenses', 'planned_expenses.id', '=', 'expenses.planned_expense_id')
            ->get(['expenses.planned_expense_id', 'expenses.date', 'expenses.month_year', 'expenses.amount', 'planned_expenses.description as bill']);

        foreach ($bills->groupBy('planned_expense_id') as $id => $payments) {
            $items[] = [
                'key' => 'bill:' . $id,
                'category' => 'bills',
                'name' => $payments->first()->bill,
                'months' => $this->byMonth($payments, fn ($payment) => $payment->date ?? $payment->month_year, fn ($payment) => (float) $payment->amount),
            ];
        }

        $spent = DB::table('receipt_allocated_to_amounts as amounts')
            ->join('receipt_allocated_to as lines', 'lines.id', '=', 'amounts.receipt_allocated_to_id')
            ->join('receipts', 'receipts.id', '=', 'lines.receipt_id')
            ->where('receipts.account_id', $accountId)
            ->get(['lines.allocated_to', 'receipts.date', 'receipts.created_at', 'amounts.amount', 'amounts.sales_tax_rate']);

        // Each budget's spending: [date, amount] (by its name, so a budget's
        // receipts and its typed-in changes are one slice).
        $budgets = [];
        foreach ($spent as $row) {
            $name = trim((string) $row->allocated_to);
            $budgets[mb_strtolower($name)]['name'] ??= $name !== '' ? $name : '(No budget)';
            $budgets[mb_strtolower($name)]['rows'][] = [$row->date ?? $row->created_at, (float) $row->amount * (1 + (float) $row->sales_tax_rate / 100)];
        }
        foreach ($this->typedLower($accountId) as [$name, $date, $amount]) {
            $budgets[mb_strtolower($name)]['name'] ??= $name;
            $budgets[mb_strtolower($name)]['rows'][] = [$date, $amount];
        }

        foreach ($budgets as $key => $budget) {
            $items[] = [
                'key' => 'budget:' . $key,
                'category' => 'budgets',
                'name' => $budget['name'],
                'months' => $this->byMonth($budget['rows'], fn ($row) => $row[0], fn ($row) => $row[1]),
            ];
        }

        usort($items, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return response()->json($items);
    }

    // Amounts added up by month: ['YYYY-MM' => amount].
    // Each time a budget's amount was typed lower on the Plan tab: [the
    // budget's name (as it is now), the change's date, how much lower]. (A
    // typed-in change is an entry with no reason; the first entry of a line
    // typed in isn't a change.)
    private function typedLower(int $accountId): array
    {
        $lower = [];
        $balances = BudgetBalance::where('account_id', $accountId)->get()
            ->groupBy(fn ($entry) => BudgetBalance::orderKey($entry));

        foreach ($balances as $entries) {
            $entries = $entries->sortBy(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))->values();
            $name = trim((string) $entries->last()->description);
            for ($e = 1; $e < $entries->count(); $e++) {
                $entry = $entries[$e];
                $drop = round((float) $entries[$e - 1]->amount - (float) $entry->amount, 2);
                if ($entry->source === '' && $entry->receipt_id === null && $drop > 0 && $name !== '') {
                    $lower[] = [$name, $entry->date ?? $entry->created_at, $drop];
                }
            }
        }

        return $lower;
    }

    private function byMonth($rows, callable $date, callable $amount): array
    {
        $months = [];
        foreach ($rows as $row) {
            $month = Carbon::parse($date($row))->format('Y-m');
            $months[$month] = ($months[$month] ?? 0) + $amount($row);
        }
        ksort($months);

        return array_map(fn ($total) => round($total, 2), $months);
    }

    // What's owed, month by month (the end of each month; this month: today),
    // from the account's first credit account balance (or a year back) to
    // this month, debt by debt:
    //  - each credit account (credit cards, lines of credit): its balance then,
    //  - each mortgage with an amount owing: estimated (see mortgageOwing).
    // { months: ['YYYY-MM', ...], debts: [{ key, name, kind, estimated, values: [...] }] }
    public function debts()
    {
        $credit = DebitCreditAccount::with('balances')
            ->where('account_id', activeAccountId())
            ->where('type', 'credit')
            ->orderBy('id')
            ->get()
            ->filter(fn ($account) => $account->balances->isNotEmpty());

        $mortgages = PlannedExpense::with('plannedExpenseDetails')
            ->where('account_id', activeAccountId())
            ->where('is_mortgage', true)
            ->whereNotNull('amount_owing')
            ->orderBy('id')
            ->get();

        $today = Carbon::today();
        $firstDate = $credit->flatMap(fn ($account) => $account->balances->pluck('date'))
            ->filter()
            ->min();
        $first = ($firstDate ? Carbon::parse($firstDate) : $today->copy()->subYear())->startOfMonth();

        // Each month's last day (this month: today).
        $ends = [];
        for ($month = $first->copy(); $month->lte($today); $month->addMonthNoOverflow()) {
            $ends[$month->format('Y-m')] = $month->isSameMonth($today) ? $today->copy() : $month->copy()->endOfMonth();
        }

        $debts = [];

        foreach ($credit as $account) {
            $balances = $account->balances
                ->sortBy(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
                ->values();
            $debts[] = [
                'key' => 'account:' . $account->id,
                'name' => $account->description,
                'kind' => 'credit',
                'estimated' => false,
                // (Before its first balance: that balance, so adding an
                // account later isn't a jump.)
                'values' => array_values(array_map(function (Carbon $end) use ($balances) {
                    $day = $end->toDateString();
                    $latest = $balances->last(fn ($entry) => ($entry->date?->toDateString() ?? '0000-00-00') <= $day) ?? $balances->first();
                    return round((float) $latest->amount, 2);
                }, $ends)),
            ];
        }

        foreach ($mortgages as $mortgage) {
            $debts[] = [
                'key' => 'mortgage:' . $mortgage->id,
                'name' => $mortgage->description,
                'kind' => 'mortgage',
                'estimated' => true,
                'values' => array_values($this->mortgageOwing($mortgage, array_keys($ends))),
            ];
        }

        return response()->json(['months' => array_keys($ends), 'debts' => $debts]);
    }

    // The overall balance (as on the Accounts tab: Total Assets less Total
    // Liabilities), month by month (the end of each month; this month:
    // today), from the account's first bank or credit balance:
    //  - assets: every bank account's balance then, and each mortgage's
    //    equity (its net sale price less what was owing: less than nothing
    //    if more was owing),
    //  - liabilities: what was owed on every credit account then.
    // A mortgage's amount owing then is estimated (see mortgageOwing); its net
    // sale price is the one it has now.
    // [{ month: 'YYYY-MM', assets, liabilities, overall, estimated, so_far }]
    public function overall()
    {
        $accounts = DebitCreditAccount::with('balances')
            ->where('account_id', activeAccountId())
            ->get()
            ->filter(fn ($account) => $account->balances->isNotEmpty());

        $firstDate = $accounts->flatMap(fn ($account) => $account->balances->pluck('date'))->filter()->min();
        if (! $firstDate) {
            return response()->json(['months' => [], 'estimated' => false]);
        }

        $mortgages = PlannedExpense::with('plannedExpenseDetails')
            ->where('account_id', activeAccountId())
            ->where('is_mortgage', true)
            ->whereNotNull('amount_owing')
            ->orderBy('id')
            ->get();

        $today = Carbon::today();
        $ends = [];
        for ($month = Carbon::parse($firstDate)->startOfMonth(); $month->lte($today); $month->addMonthNoOverflow()) {
            $ends[$month->format('Y-m')] = $month->isSameMonth($today) ? $today->copy() : $month->copy()->endOfMonth();
        }
        $owing = $mortgages->map(fn ($mortgage) => $this->mortgageOwing($mortgage, array_keys($ends)));

        // Each account's balances in order (no date: before the dated ones).
        $sorted = $accounts->map(fn ($account) => [
            'credit' => $account->type === 'credit',
            'balances' => $account->balances
                ->sortBy(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
                ->values(),
        ]);

        $months = [];
        foreach ($ends as $key => $end) {
            $day = $end->toDateString();
            $assets = 0;
            $liabilities = 0;
            // (Before an account's first balance: that balance, so adding an
            // account later isn't a jump.)
            foreach ($sorted as $account) {
                $latest = $account['balances']->last(fn ($entry) => ($entry->date?->toDateString() ?? '0000-00-00') <= $day) ?? $account['balances']->first();
                if ($account['credit']) {
                    $liabilities += (float) $latest->amount;
                } else {
                    $assets += (float) $latest->amount;
                }
            }
            foreach ($mortgages as $i => $mortgage) {
                $assets += (float) ($mortgage->home_value ?? 0) - ($owing[$i][$key] ?? 0);
            }
            $months[] = [
                'month' => $key,
                'assets' => round($assets, 2),
                'liabilities' => round($liabilities, 2),
                'overall' => round($assets - $liabilities, 2),
                'so_far' => $end->isSameDay($today),
            ];
        }

        return response()->json(['months' => $months, 'estimated' => $mortgages->isNotEmpty()]);
    }

    // A mortgage's balance at the end of each month, estimated: its Amount
    // owing as of when the mortgage was last saved, then each month the
    // interest added (compounded twice a year, as in Canada) and the month's
    // payments taken off (the ones ticked paid, or the regular payment for a
    // month with none in the plan); going back, the other way round.
    // ['YYYY-MM' => amount]
    private function mortgageOwing(PlannedExpense $mortgage, array $months): array
    {
        $rate = (float) ($mortgage->interest_rate ?? 0) / 100;
        $monthly = (1 + $rate / 2) ** (1 / 6) - 1;

        // The regular payment, as a monthly amount.
        $detail = $mortgage->plannedExpenseDetails->sortByDesc('effective_date')->first();
        $perYear = ['weekly' => 52, 'biweekly' => 26, 'monthly' => 12, 'quarterly' => 4, 'yearly' => 1][$detail?->frequency] ?? 0;
        $regular = $detail ? (float) $detail->amount * $perYear / 12 : 0;

        // What was paid each month (planned months only).
        $planned = Expense::where('account_id', $mortgage->account_id)
            ->where('planned_expense_id', $mortgage->id)
            ->get(['month_year', 'amount', 'paid'])
            ->groupBy(fn ($expense) => Carbon::parse($expense->month_year)->format('Y-m'));
        $paidIn = fn (string $month) => isset($planned[$month])
            ? (float) $planned[$month]->where('paid', true)->sum('amount')
            : $regular;

        $anchor = ($mortgage->updated_at ?? now())->format('Y-m');
        $owing = [];

        // From the anchor month on (its end: what was typed, then that
        // month's payments still to come aren't counted).
        $balance = (float) $mortgage->amount_owing;
        foreach ($months as $month) {
            if ($month < $anchor) {
                continue;
            }
            if ($month > $anchor) {
                $balance = $balance * (1 + $monthly) - $paidIn($month);
            }
            $owing[$month] = max(0, round($balance, 2));
        }

        // Before it: back a month at a time.
        $balance = (float) $mortgage->amount_owing;
        $month = $anchor;
        foreach (array_reverse($months) as $earlier) {
            if ($earlier >= $anchor) {
                continue;
            }
            // From the end of $earlier to the end of $month.
            while ($month > $earlier) {
                $balance = ($balance + $paidIn($month)) / (1 + $monthly);
                $month = Carbon::parse($month . '-01')->subMonthNoOverflow()->format('Y-m');
            }
            $owing[$earlier] = max(0, round($balance, 2));
        }

        ksort($owing);
        return $owing;
    }
}
