<?php

namespace App\Http\Controllers\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\User;
use App\Models\AccountInvitation;
use App\Http\Controllers\AccountInvitationController;

class CreateAccountController extends Controller
{
	public function create()
	{
		return inertia('Authentication/CreateAccount');
	}

	public function store(Request $request)
	{
		$user = User::make($request->validate([
      'name' => 'required',
      'email' => 'required|email|unique:users',
      'password' => 'required|min:8'
    ]));
    $user->save();

    // Every new user gets their own account (named after them by default) to
    // keep data in, with default settings. Except someone signing up to
    // accept a read/write invitation: the shared account is theirs to use.
    // (With a read-only one, they get their own as well, to put data in.)
    $invitation = AccountInvitation::usable($request->session()->get('pending_invitation'));
    $joiningReadWrite = $invitation && !$invitation->readonly
      && strtolower($invitation->email) === strtolower($user->email);
    if (!$joiningReadWrite) {
      createAccountFor($user);
    }

    Auth::login($user);

    // Accepts an account invitation whose link they opened before signing up.
    return AccountInvitationController::afterSignIn($request);
	}
}
