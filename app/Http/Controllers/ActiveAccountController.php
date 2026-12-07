<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Switches which account's data is shown (the Account menu in the header).
 */
class ActiveAccountController extends Controller
{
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
