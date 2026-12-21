<?php

namespace App\Http\Controllers\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\User;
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
    // keep data in, with default settings.
    createAccountFor($user);

    Auth::login($user);

    // Accepts an account invitation whose link they opened before signing up.
    return AccountInvitationController::acceptPending($request);
	}
}
