<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\AccountCopier;
use Illuminate\Http\Request;

/**
 * Switches which account's data is shown (the account tabs under the
 * header), and adds new accounts (the + tab).
 */
class ActiveAccountController extends Controller
{
    // Makes a new account for the logged-in user and switches to it: empty,
    // or with a copy of all the data of another account they can see.
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'copy_from' => 'nullable|integer',
        ], [
            'description.required' => 'Enter a name for the account.',
        ]);

        $copyFrom = $validated['copy_from'] ?? null;
        if ($copyFrom !== null) {
            // Only from an account this user has access to (read only is fine).
            abort_unless(userAccounts()->contains('id', $copyFrom), 403);

            // Its settings are copied too, so none of the new account's defaults.
            $account = Account::create(['description' => trim($validated['description'])]);
            $account->users()->attach($user->id, ['readonly' => false]);
            AccountCopier::copy($copyFrom, $account->id);
        } else {
            $account = createAccountFor($user, trim($validated['description']));
        }

        $request->session()->put('active_account_id', $account->id);

        return redirect('/');
    }

    // Renames the account being shown (its settings, under its tab). Only
    // for someone who can edit it (see routes/web.php).
    public function rename(Request $request)
    {
        $validated = $request->validate([
            'description' => 'required|string|max:255',
        ], [
            'description.required' => 'Enter a name for the account.',
        ]);

        activeAccount()->update(['description' => trim($validated['description'])]);

        return back();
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
