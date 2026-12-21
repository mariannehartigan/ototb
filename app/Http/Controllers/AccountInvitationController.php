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
 * afterSignIn, called by the sign-in and create-account pages).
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
    // The link in the email. The invitation is for the email address it was
    // sent to, never for whoever happens to be signed in on that browser.
    public function accept(Request $request, string $token)
    {
        $invitation = AccountInvitation::usable($token);

        if (!$invitation) {
            // (Someone not signed in sees it on the sign-in page.)
            return redirect(Auth::check() ? '/' : '/login')
                ->with('notice', 'This invitation link has expired or has already been used.');
        }

        $invitee = self::userWithEmail($invitation->email);

        // They have a user: they get the access now (opening the link shows
        // they have the email), and see it once signed in as themselves.
        if ($invitee) {
            $message = self::grant($invitation, $invitee);

            if (Auth::id() === $invitee->id) {
                self::show($invitation->account_id);
                return redirect('/')->with('notice', $message);
            }

            if (Auth::check()) {
                return redirect('/')->with('notice',
                    "This invitation was for {$invitation->email}, and they now have access to the {$invitation->account->description} account. Sign in as {$invitation->email} to see it.");
            }

            // Shown after they sign in (see afterSignIn).
            $request->session()->put('accepted_invitation', [
                'user_id' => $invitee->id,
                'account_id' => $invitation->account_id,
                'message' => $message,
            ]);
            $request->session()->put('invitation_email', $invitation->email);
            return redirect('/login');
        }

        // No user with that email yet: they make one (with that email), and
        // it's accepted then.
        if (Auth::check()) {
            return redirect('/')->with('notice',
                "This invitation is for {$invitation->email}, who doesn't have an On Top of the Bills login yet. Sign out, then open the link again to create one.");
        }

        $request->session()->put('pending_invitation', $token);
        $request->session()->put('invitation_email', $invitation->email);
        return redirect('/createaccount');
    }

    // After signing in or creating an account: finishes an invitation whose
    // link they opened first. Returns where to go.
    public static function afterSignIn(Request $request)
    {
        $session = $request->session();
        $user = Auth::user();
        $accepted = $session->pull('accepted_invitation');
        $token = $session->pull('pending_invitation');
        $session->forget('invitation_email');

        if (!$user) {
            return redirect('/');
        }

        // Already accepted for them: show it.
        if ($accepted && $accepted['user_id'] === $user->id) {
            self::show($accepted['account_id']);
            return redirect('/')->with('notice', $accepted['message']);
        }

        // Waiting for them to make a login: only if it's with the invited email.
        if ($token) {
            $invitation = AccountInvitation::usable($token);
            if (!$invitation) {
                return redirect('/')->with('notice', 'This invitation link has expired or has already been used.');
            }
            if (strtolower($user->email) !== strtolower($invitation->email)) {
                return redirect('/')->with('notice',
                    "The invitation was for {$invitation->email}, so it wasn't accepted for {$user->email}.");
            }
            $message = self::grant($invitation, $user);
            self::show($invitation->account_id);
            return redirect('/')->with('notice', $message);
        }

        return redirect('/');
    }

    // Gives the user access to the account (or more access, never less), and
    // marks the invitation used. Returns the message for the header.
    private static function grant(AccountInvitation $invitation, User $user): string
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

        $access = $readonly ? 'read-only' : 'read/write';
        return "You now have {$access} access to the {$account->description} account.";
    }

    // Shows that account (for the signed-in user).
    private static function show(int $accountId): void
    {
        session()->put('active_account_id', $accountId);
        request()->attributes->remove('activeAccount:' . Auth::id());
    }

    private static function userWithEmail(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
    }
}
