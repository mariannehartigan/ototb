<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Switches which account's data is shown (the account tabs under the
 * header), and adds new accounts (the + tab).
 */
class ActiveAccountController extends Controller
{
    // Makes a new account for the logged-in user and switches to it.
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'description' => 'required|string|max:255',
        ], [
            'description.required' => 'Enter a name for the account.',
        ]);

        $account = createAccountFor($user, trim($validated['description']));

        $request->session()->put('active_account_id', $account->id);

        return redirect('/');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'required|integer',
        ]);

        // Only accounts this user has access to.
        abort_unless(userAccounts()->contains('id', $validated['account_id']), 403);

        $request->session()->put('active_account_id', $validated['account_id']);

        return redirect('/');
    }
}
