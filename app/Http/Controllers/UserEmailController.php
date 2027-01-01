<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Account, in the avatar menu: the signed-in person's email address
// changed (the one they sign in with). Their password is asked for, so
// someone at a computer left signed in can't take the login over.
class UserEmailController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.unique' => 'Someone already signs in with that email address.',
            'current_password.current_password' => 'That password isn\'t right.',
            'current_password.required' => 'Type your password to change your email address.',
        ]);

        $user->email = trim($validated['email']);
        $user->save();

        return back();
    }
}
