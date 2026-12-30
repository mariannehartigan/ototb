<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DebitCreditAccount;
use App\Support\BalanceHistory;

class AccountController extends Controller
{
    // Adds a debit or credit account (from the Debit and Credit Accounts
    // page), with its starting balance dated today.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:debit,credit'],
            'description' => ['required', 'string'],
            'amount' => ['nullable', 'numeric'],
        ]);

        $account = DebitCreditAccount::create([
            'description' => $validated['description'],
            'type' => $validated['type'],
            'account_id' => activeAccountId(),
        ]);

        $account->balances()->create([
            'amount' => $validated['amount'] ?? 0,
            'date' => now()->toDateString(),
            'source' => '',
            'account_id' => activeAccountId(),
        ]);

        return back();
    }

    // Renames an account and/or changes its amount (either may be sent).
    // Changing the amount adds a new balance entry dated today.
    // Earlier entries are kept; the page shows only the most recent one.
    public function update(Request $request, DebitCreditAccount $account)
    {
        abort_unless($account->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'description' => ['sometimes', 'required', 'string'],
            'amount' => ['sometimes', 'required', 'numeric'],
            // An explanation of the change (not needed).
            'note' => ['nullable', 'string', 'max:255'],
            // A credit account's statement (each can be left blank).
            'due_date' => ['sometimes', 'nullable', 'date'],
            'statement_balance' => ['sometimes', 'nullable', 'numeric'],
            'minimum_payment' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ], [
            'due_date.date' => 'Enter the Due date.',
            'statement_balance.numeric' => 'The Statement balance must be a number.',
            'minimum_payment.numeric' => 'The Minimum payment must be a number.',
            'minimum_payment.min' => 'The Minimum payment cannot be less than 0.',
        ]);

        // (Saved by themselves: the balance isn't changed.)
        $statement = array_intersect_key($validated, array_flip(['due_date', 'statement_balance', 'minimum_payment']));
        if ($statement) {
            \App\Support\UndoRecorder::describe('Changed ' . $account->description . "'s statement");
            $account->update($statement);
        }
        $note = trim((string) ($validated['note'] ?? '')) ?: null;

        if (array_key_exists('description', $validated)) {
            $account->update(['description' => $validated['description']]);
        }

        if (!array_key_exists('amount', $validated)) {
            return back();
        }

        $current = $account->latestBalance();

        if ($current && round((float) $validated['amount'], 2) === round((float) $current->amount, 2)) {
            // Just an explanation: it goes with the amount as it is now.
            if ($note) {
                $current->update(['note' => $note]);
            }
            return back();
        }

        $account->balances()->create([
            'amount' => $validated['amount'],
            'date' => now()->toDateString(),
            'note' => $note,
            // (Typed in: no reason needed.)
            'source' => '',
            'account_id' => activeAccountId(),
        ]);

        return back();
    }

    // Every change of an account's balance, newest first (the Plan tab's
    // arrow beside a credit account).
    public function history(DebitCreditAccount $account)
    {
        abort_unless($account->account_id === activeAccountId(), 403);

        return response()->json(BalanceHistory::of(
            $account->balances()->with('user:id,name')->get()
        ));
    }
}
