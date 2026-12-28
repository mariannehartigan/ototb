<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Receipt;
use App\Models\BudgetBalance;
use App\Models\DebitCreditAccount;

class ReceiptController extends Controller
{
    // Saves a receipt from the Reconcile Expense form (Done): the total, the
    // account it was paid from, and each line (budget + amounts at their tax
    // rates). Then updates the account's balance and each budget's balance.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receipt_total' => ['required', 'numeric'],
            // Only this account's own debit/credit accounts.
            'from_account' => ['required', 'integer', Rule::exists('debit_credit_accounts', 'id')->where('account_id', activeAccountId())],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.allocated_to' => ['required', 'string'],
            'lines.*.amounts' => ['required', 'array', 'min:1'],
            'lines.*.amounts.*.amount' => ['required', 'numeric'],
            'lines.*.amounts.*.sales_tax_rate' => ['required', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'Add at least one line, with where it goes in To.',
            'lines.*.allocated_to.required' => 'Choose where each line goes, in To.',
            'lines.*.amounts.required' => 'Each line needs at least one amount.',
        ]);

        // Every penny has to be allocated: the lines (Remaining included) must
        // add up to the receipt total.
        $allocated = round(array_sum(array_map(fn ($line) => $this->lineTotal($line), $validated['lines'])), 2);
        $unallocated = round((float) $validated['receipt_total'] - $allocated, 2);
        if ($unallocated != 0) {
            throw ValidationException::withMessages([
                'receipt_total' => 'Choose where Remaining goes, in To, or make Remaining zero.',
            ]);
        }

        DB::transaction(function () use ($validated) {
            $receipt = Receipt::create([
                'account_id' => activeAccountId(),
                'receipt_total' => $validated['receipt_total'],
                'from_account' => $validated['from_account'],
            ]);

            foreach ($validated['lines'] as $line) {
                $allocatedTo = $receipt->allocatedTo()->create([
                    'allocated_to' => $line['allocated_to'],
                ]);
                $allocatedTo->amounts()->createMany($line['amounts']);
            }

            $this->updateFromAccount($receipt->fromAccount, (float) $validated['receipt_total']);
            $this->updateBudgetBalances($validated['lines']);
        });

        return back();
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
    private function updateFromAccount(DebitCreditAccount $account, float $receiptTotal): void
    {
        $current = (float) ($account->latestBalance()?->amount ?? 0);
        $change = $account->type === 'credit' ? $receiptTotal : -$receiptTotal;

        $account->balances()->create([
            'amount' => round($current + $change, 2),
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);
    }

    // Each budget's balance goes down by the total allocated to it (amounts
    // plus their sales tax). Lines for the same budget are added together, and
    // each budget gets one new balance entry dated today.
    private function updateBudgetBalances(array $lines): void
    {
        $totals = [];
        foreach ($lines as $line) {
            $totals[$line['allocated_to']] = ($totals[$line['allocated_to']] ?? 0) + $this->lineTotal($line);
        }

        foreach ($totals as $description => $total) {
            $current = BudgetBalance::where('account_id', activeAccountId())
                ->where('description', $description)
                ->get()
                ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
                ->first();

            // Not a budget of this account: nothing to take it off.
            if (!$current) {
                continue;
            }

            BudgetBalance::create([
                'planned_budget_id' => $current->planned_budget_id,
                'description' => $current->description,
                'amount' => round((float) $current->amount - round($total, 2), 2),
                'date' => now()->toDateString(),
                'account_id' => activeAccountId(),
            ]);
        }
    }
}
