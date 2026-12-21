<?php

namespace App\Http\Controllers;

use App\Models\AccountInvitation;
use App\Models\User;
use App\Notifications\AccountInvitationEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sharing an account (Manage Accounts > Permit another user to access this
 * account): emails an invitation link; opening it gives that person access.
 *
 * Someone not signed in is sent to sign in (or create an account) first: the
 * link is kept in their session, and accepted once they're in (see
 * acceptPending, called by the sign-in and create-account pages).
 */
class AccountInvitationController extends Controller
{
    private const DAYS_VALID = 7;

    // Sends an invitation, for an account the signed-in user can edit.
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'account_id' => 'required|integer',
            'readonly' => 'required|boolean',
        ], [
            'email.required' => 'Enter their email address.',
            'email.email' => 'Enter a whole email address, e.g. name@example.com.',
        ]);

        $account = userAccounts()->firstWhere('id', $validated['account_id']);
        abort_unless($account && !$account->pivot->readonly, 403);

        $email = strtolower(trim($validated['email']));

        if ($email === strtolower($user->email)) {
            throw ValidationException::withMessages(['email' => 'That is your own email address.']);
        }

        $alreadyIn = $account->users()->whereRaw('LOWER(email) = ?', [$email])->exists();
        if ($alreadyIn) {
            throw ValidationException::withMessages(['email' => "They already have access to {$account->description}."]);
        }

        $token = Str::random(48);
        $invitation = AccountInvitation::create([
            'account_id' => $account->id,
            'invited_by' => $user->id,
            'email' => $email,
            'readonly' => (bool) $validated['readonly'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::DAYS_VALID),
        ]);

        try {
            Notification::route('mail', $email)->notify(new AccountInvitationEmail(
                $user->name,
                $user->email,
                $invitation->readonly,
                url('/invitation/' . $token),
            ));
        } catch (\Throwable $error) {
            $invitation->delete();
            Log::error('Account invitation email failed: ' . $error->getMessage());
            throw ValidationException::withMessages(['email' => "The email couldn't be sent just now. Please try again later."]);
        }

        // (The form says it was sent.)
        return back();
    }

    // The link in the email.
    public function accept(Request $request, string $token)
    {
        $invitation = AccountInvitation::usable($token);

        if (!$invitation) {
            // (Someone not signed in sees it on the sign-in page.)
            return redirect(Auth::check() ? '/' : '/login')
                ->with('notice', 'This invitation link has expired or has already been used.');
        }

        if (!Auth::check()) {
            $request->session()->put('pending_invitation', $token);
            return redirect('/login');
        }

        return redirect('/')->with('notice', self::acceptFor($invitation, Auth::user()));
    }

    // After signing in or creating an account: accepts the invitation whose
    // link they opened before, if there is one. Returns where to go.
    public static function acceptPending(Request $request)
    {
        $token = $request->session()->pull('pending_invitation');
        if (!$token || !Auth::check()) {
            return redirect('/');
        }

        $invitation = AccountInvitation::usable($token);
        if (!$invitation) {
            return redirect('/')->with('notice', 'This invitation link has expired or has already been used.');
        }

        return redirect('/')->with('notice', self::acceptFor($invitation, Auth::user()));
    }

    // Gives the user access to the account (or more access, never less), and
    // shows that account. Returns the message for the header.
    private static function acceptFor(AccountInvitation $invitation, User $user): string
    {
        $account = $invitation->account;
        $existing = $user->accounts()->where('accounts.id', $account->id)->first();

        if (!$existing) {
            $user->accounts()->attach($account->id, ['readonly' => $invitation->readonly]);
            $readonly = $invitation->readonly;
        } elseif ($existing->pivot->readonly && !$invitation->readonly) {
            $user->accounts()->updateExistingPivot($account->id, ['readonly' => false]);
            $readonly = false;
        } else {
            $readonly = (bool) $existing->pivot->readonly;
        }

        $invitation->update(['accepted_by' => $user->id, 'accepted_at' => now()]);

        session()->put('active_account_id', $account->id);
        request()->attributes->remove('activeAccount:' . $user->id);

        $access = $readonly ? 'read-only' : 'read/write';
        return "You now have {$access} access to the {$account->description} account.";
    }
}
