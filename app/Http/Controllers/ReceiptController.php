<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Receipt;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;
use App\Models\AccountBalance;
use App\Models\Store;
use App\Support\BalanceDates;

class ReceiptController extends Controller
{
    // Saves a receipt from the Reconcile Expense form (Apply): the total, the
    // account it was paid from, and each line (with what it was: its
    // budget's explanation; together, the receipt's description and the
    // account's explanation) (budget + amounts at their tax
    // rates). Then updates the account's balance and each budget's balance.
    public function store(Request $request)
    {
        // (What Undo, and the balances it changes, call it.)
        \App\Support\UndoRecorder::describe('Reconciled expense');

        [$validated, $description, $balances] = $this->checked($request, true);

        DB::transaction(function () use ($validated, $description, $balances) {
            $receipt = Receipt::create([
                'account_id' => activeAccountId(),
                'date' => $validated['date'],
                'receipt_total' => $validated['receipt_total'],
                'description' => $description,
                'from_account' => $validated['from_account'],
                'store_id' => $this->storeNamed($validated['store'] ?? null)?->id,
            ]);

            if (! empty($validated['bank_transaction_id'])) {
                \App\Models\BankTransaction::where('id', $validated['bank_transaction_id'])->update(['receipt_id' => $receipt->id, 'skipped' => false]);
            }

            $this->apply($receipt, $validated, $description, $balances);
        });

        return back();
    }

    // A reconciled expense as the Reconcile Expense form shows it
    // (Investigate, in a balance's history): its Date, Total, From account,
    // Store, and each line with the balance it went to (by its key) and its
    // amounts at their tax rates.
    public function show(Receipt $receipt)
    {
        abort_unless($receipt->account_id === activeAccountId(), 403);

        // Each line's balance, by the name it went to: the receipt's own
        // entries first (two balances can share a name, e.g. Tithe), then
        // any balance of that name.
        $keys = [];
        foreach (BudgetBalance::where('receipt_id', $receipt->id)->get() as $entry) {
            $keys[$entry->description] ??= BudgetBalance::orderKey($entry);
        }
        foreach (BudgetBalance::where('account_id', activeAccountId())->orderBy('id')->get() as $entry) {
            $keys[$entry->description] ??= BudgetBalance::orderKey($entry);
        }

        // Who entered it: the person on its first balance entry (budget or
        // account; a receipt doesn't keep it itself).
        $first = collect([
            BudgetBalance::where('receipt_id', $receipt->id)->whereNotNull('user_id')->with('user:id,name')->orderBy('created_at')->orderBy('id')->first(),
            \App\Models\AccountBalance::where('receipt_id', $receipt->id)->whereNotNull('user_id')->with('user:id,name')->orderBy('created_at')->orderBy('id')->first(),
        ])->filter()->sortBy('created_at')->first();

        return response()->json([
            'id' => $receipt->id,
            'date' => $receipt->date?->toDateString(),
            // "Originally entered (when) by (who)".
            'entered_at' => $receipt->created_at?->toIso8601String(),
            'entered_by' => $first?->user?->name ?? 'Unknown',
            'receipt_total' => round((float) $receipt->receipt_total, 2),
            'from_account' => $receipt->from_account,
            'store' => $receipt->store?->name ?? '',
            'lines' => $receipt->allocatedTo()->with('amounts')->orderBy('id')->get()->map(fn ($line) => [
                'budget' => $keys[$line->allocated_to] ?? '',
                'description' => $line->description ?? '',
                'amounts' => $line->amounts->sortBy('id')->values()->map(fn ($amount) => [
                    'amount' => round((float) $amount->amount, 2),
                    'sales_tax_rate' => round((float) $amount->sales_tax_rate, 3),
                ]),
            ]),
        ]);
    }

    // Update expense (Reconcile Expense, opened with Investigate): what the
    // expense did to its account and budgets is taken back off (the
    // balances after it follow), and it's saved and put on again as it is
    // now, on its Date. Undo puts it all back.
    public function update(Request $request, Receipt $receipt)
    {
        abort_unless($receipt->account_id === activeAccountId(), 403);

        \App\Support\UndoRecorder::describe('Changed a reconciled expense');

        // (Checked first: nothing is changed if something's missing.)
        $this->checked($request, false);

        DB::transaction(function () use ($request, $receipt) {
            // (Off first, so each balance's latest entry is as it would be
            // without it.)
            $entries = BudgetBalance::where('receipt_id', $receipt->id)->get()
                ->concat(AccountBalance::where('receipt_id', $receipt->id)->get());
            foreach ($entries as $entry) {
                BalanceDates::remove($entry);
            }

            [$validated, $description, $balances] = $this->checked($request, false);

            foreach ($receipt->allocatedTo()->with('amounts')->get() as $line) {
                $line->amounts->each->delete();
                $line->delete();
            }
            $receipt->update([
                'date' => $validated['date'],
                'receipt_total' => $validated['receipt_total'],
                'description' => $description,
                'from_account' => $validated['from_account'],
                'store_id' => $this->storeNamed($validated['store'] ?? null)?->id,
            ]);

            $this->apply($receipt->fresh(), $validated, $description, $balances);
        });

        return back();
    }

    // The form, checked: [what was sent, the receipt's description, each
    // balance's latest entry by its key] (or back with what's wrong).
    private function checked(Request $request, bool $new): array
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'receipt_total' => ['required', 'numeric'],
            // Only this account's own debit/credit accounts.
            // Where it was bought (if given): a store already in the list, or
            // a new one.
            'store' => ['nullable', 'string', 'max:100'],
            'from_account' => ['required', 'integer', Rule::exists('debit_credit_accounts', 'id')->where('account_id', activeAccountId())],
            // Reconciled from the "To reconcile" list: that transaction (it
            // comes off the list). (Updating: it stays with the expense.)
            'bank_transaction_id' => $new
                ? ['nullable', 'integer', Rule::exists('bank_transactions', 'id')->where('account_id', activeAccountId())]
                : ['nullable'],
            'lines' => ['required', 'array', 'min:1'],
            // Which balance (its key, e.g. "item:12", "tithe": two can have the
            // same name).
            'lines.*.budget' => ['required', 'string'],
            // What each part was (if given).
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.amounts' => ['required', 'array', 'min:1'],
            'lines.*.amounts.*.amount' => ['required', 'numeric'],
            'lines.*.amounts.*.sales_tax_rate' => ['required', 'numeric', 'min:0'],
        ], [
            'date.required' => 'Enter the Date.',
            'date.date' => 'Enter the Date.',
            'date.before_or_equal' => 'The Date cannot be after today.',
            'lines.required' => 'Choose what it is applied to.',
            'lines.*.budget.required' => 'Choose a budget for each line.',
            'lines.*.amounts.required' => 'Each line needs at least one amount.',
        ]);

        // Every penny has to be allocated: the lines (Remaining included) must
        // add up to the receipt total.
        $allocated = round(array_sum(array_map(fn ($line) => $this->lineTotal($line), $validated['lines'])), 2);
        $unallocated = round((float) $validated['receipt_total'] - $allocated, 2);
        if ($unallocated != 0) {
            throw ValidationException::withMessages([
                'receipt_total' => 'Choose a budget for Remaining, or make Remaining zero.',
            ]);
        }

        // The receipt's description: its lines', e.g. "Groceries; Jerry can"
        // (none given: none).
        $description = $this->joined(array_map(fn ($line) => $line['description'] ?? '', $validated['lines']));

        // Each line's balance as it is now (one not of this account, or gone
        // since the page was loaded: choose again).
        $balances = BudgetBalance::where('account_id', activeAccountId())->get()
            ->groupBy(fn ($entry) => BudgetBalance::orderKey($entry))
            ->map(fn ($entries) => BudgetBalance::latestOf($entries));
        foreach ($validated['lines'] as $l => $line) {
            if (! isset($balances[$line['budget']])) {
                throw ValidationException::withMessages(['lines' => 'That budget is no longer there: choose it again.']);
            }
            $validated['lines'][$l]['allocated_to'] = $balances[$line['budget']]->description;
        }

        return [$validated, $description, $balances];
    }

    // The receipt's lines saved, and what it does to its account and
    // budgets put on, on its Date.
    private function apply(Receipt $receipt, array $validated, ?string $description, $balances): void
    {
        foreach ($validated['lines'] as $line) {
            $allocatedTo = $receipt->allocatedTo()->create([
                'allocated_to' => $line['allocated_to'],
                'description' => trim($line['description'] ?? '') ?: null,
            ]);
            $allocatedTo->amounts()->createMany($line['amounts']);
        }

        $entries = [
            $this->updateFromAccount($receipt, (float) $validated['receipt_total'], $description),
            ...$this->updateBudgetBalances($receipt, $validated['lines'], $balances),
        ];

        // Each change on the expense's Date (made today, then moved
        // there: the balances in between follow).
        foreach ($entries as $entry) {
            BalanceDates::move($entry, $validated['date']);
        }
    }

    // The store of that name (spaces and capitals aside), made if it's new;
    // none given: none.
    private function storeNamed(?string $name): ?Store
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            return null;
        }

        return Store::named(activeAccountId(), $name)
            ?? Store::create(['account_id' => activeAccountId(), 'name' => $name]);
    }

    // What makes a budget balance entry part of its balance (see
    // BudgetBalance::sameBalance).
    public static function kindOf(BudgetBalance $entry): array
    {
        return [
            'planned_budget_id' => $entry->planned_budget_id,
            'is_five_week_savings' => $entry->is_five_week_savings,
            'is_weekly_budget_tally' => $entry->is_weekly_budget_tally,
            'weekly_budget_id' => $entry->weekly_budget_id,
            'is_tithe' => $entry->is_tithe,
            'is_month_surplus' => $entry->is_month_surplus,
            'is_plan_only' => $entry->is_plan_only,
            'plan_only_group' => $entry->plan_only_group,
        ];
    }

    // Descriptions joined with "; " (blank ones and repeats left out), or
    // null if there aren't any.
    private function joined(array $descriptions): ?string
    {
        $given = array_values(array_unique(array_filter(array_map(fn ($text) => trim((string) $text), $descriptions), fn ($text) => $text !== '')));

        return $given ? mb_strimwidth(implode('; ', $given), 0, 255, '…') : null;
    }

    // A line's total: each amount plus its sales tax, rounded to the cent
    // (the same as the Total shown on the form).
    private function lineTotal(array $line): float
    {
        $total = 0;
        foreach ($line['amounts'] as $amount) {
            $total += (float) $amount['amount'] * (1 + (float) $amount['sales_tax_rate'] / 100);
        }
        return round($total, 2);
    }

    // Debit account: the receipt total comes off. Credit account: it's added
    // on (more owing). Saved as a new balance entry dated today.
    // ($note: the receipt's description, as the entry's explanation.)
    private function updateFromAccount(Receipt $receipt, float $receiptTotal, ?string $note): AccountBalance
    {
        $account = $receipt->fromAccount;
        $current = (float) ($account->latestBalance()?->amount ?? 0);
        $change = $account->type === 'credit' ? $receiptTotal : -$receiptTotal;

        return $account->balances()->create([
            'amount' => round($current + $change, 2),
            'date' => now()->toDateString(),
            'note' => $note,
            'receipt_id' => $receipt->id,
            'account_id' => activeAccountId(),
        ]);
    }

    // Each budget's balance goes down by the total allocated to it (amounts
    // plus their sales tax). Lines for the same budget are added together, and
    // each budget gets one new balance entry dated today.
    // Each entry's explanation: the description of the part (or parts, joined
    // with "; ") that went to that budget.
    // ($balances: each balance's latest entry, by its key.)
    private function updateBudgetBalances(Receipt $receipt, array $lines, $balances): array
    {
        $made = [];
        $totals = [];
        $notes = [];
        foreach ($lines as $line) {
            $totals[$line['budget']] = ($totals[$line['budget']] ?? 0) + $this->lineTotal($line);
            $notes[$line['budget']][] = $line['description'] ?? '';
        }

        foreach ($totals as $key => $total) {
            $current = $balances[$key];

            // (The same balance, whatever kind it is: a budget item, Tithe, a
            // weekly budget, a line typed into the Plan tab's Balances...)
            $made[] = BudgetBalance::create(self::kindOf($current) + [
                'description' => $current->description,
                'amount' => round((float) $current->amount - round($total, 2), 2),
                'date' => now()->toDateString(),
                'note' => $this->joined($notes[$key]),
                'receipt_id' => $receipt->id,
                'account_id' => activeAccountId(),
            ]);
        }

        return $made;
    }
}
