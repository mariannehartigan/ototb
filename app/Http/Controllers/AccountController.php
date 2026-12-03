<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Account;

class AccountController extends Controller
{
    // Changing an account's amount adds a new entry dated today. Earlier entries
    // are kept; the page shows only the most recent one.
    public function update(Request $request, Account $account)
    {
        abort_unless($account->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric'],
        ]);

        if (round((float) $validated['amount'], 2) === round((float) $account->amount, 2)) {
            return back();
        }

        Account::create([
            'description' => $account->description,
            'type' => $account->type,
            'amount' => $validated['amount'],
            'date' => now()->toDateString(),
            'original_account_id' => $account->groupId(),
            'user_id' => Auth::id(),
        ]);

        return back();
    }
}
