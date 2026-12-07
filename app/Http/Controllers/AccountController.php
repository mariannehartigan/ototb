<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DebitCreditAccount;

class AccountController extends Controller
{
    // Changing an account's amount adds a new balance entry dated today.
    // Earlier entries are kept; the page shows only the most recent one.
    public function update(Request $request, DebitCreditAccount $account)
    {
        abort_unless($account->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric'],
        ]);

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
