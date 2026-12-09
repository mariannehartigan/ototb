<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DebitCreditAccount;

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
        ]);

        if (array_key_exists('description', $validated)) {
            $account->update(['description' => $validated['description']]);
        }

        if (!array_key_exists('amount', $validated)) {
            return back();
        }

        $current = $account->latestBalance();

        if ($current && round((float) $validated['amount'], 2) === round((float) $current->amount, 2)) {
            return back();
        }

        $account->balances()->create([
            'amount' => $validated['amount'],
            'date' => now()->toDateString(),
            'account_id' => activeAccountId(),
        ]);

        return back();
    }
}
