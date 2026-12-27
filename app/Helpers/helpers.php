<?php

use App\Models\Account;
use Illuminate\Support\Facades\Auth;

function greeting()
{
    return 'Hello World!';
}

/**
 * The accounts the logged-in user can see: the ones they can edit first,
 * read-only ones last. Each has ->pivot->readonly.
 */
function userAccounts()
{
    $user = Auth::user();
    if (!$user) {
        return collect();
    }

    return $user->accounts()
        ->orderBy('account_user.readonly')
        ->orderBy('accounts.id')
        ->get();
}

/**
 * A new account for a user, named after them unless a description is given,
 * with default settings (tithe on, weekly budget on Fridays). The user can
 * edit it.
 */
function createAccountFor(\App\Models\User $user, ?string $description = null): Account
{
    $account = Account::create(['description' => $description ?: $user->name]);
    $account->users()->attach($user->id, ['readonly' => false]);

    $setting = \App\Models\Setting::create(['account_id' => $account->id]);
    $setting->settingChanges()->forceCreate([
        'tithe' => true,
        'use_budget' => true,
        'budget_day_of_week' => 'Friday',
        'save_for_five_budget_months' => true,
    ]);

    return $account;
}

/**
 * The account picked in the Account menu (kept in the session), or the
 * user's first account if none is picked. Looked up once per request.
 */
function activeAccount(): ?Account
{
    $request = request();
    $key = 'activeAccount:' . (Auth::id() ?? 'guest');

    if (!$request->attributes->has($key)) {
        $accounts = userAccounts();
        $pickedId = $request->hasSession() ? $request->session()->get('active_account_id') : null;

        $request->attributes->set(
            $key,
            $accounts->firstWhere('id', $pickedId) ?? $accounts->first()
        );
    }

    return $request->attributes->get($key);
}

/**
 * The id of the account whose data is shown and changed.
 * Null if the user has no accounts.
 */
function activeAccountId(): ?int
{
    return activeAccount()?->id;
}

/** Whether the logged-in user can only view the active account. */
function activeAccountIsReadonly(): bool
{
    return (bool) activeAccount()?->pivot?->readonly;
}

/**
 * Removes (no $values) or changes the rows a query finds one at a time,
 * through their models, so Undo can put each back (one query changing many
 * rows can't be). Not in the change log, as such a query wasn't.
 */
function rowByRow($query, ?array $values = null): void
{
    \App\Support\ChangeRecorder::paused(fn () => $query->get()->each(
        fn ($model) => $values === null ? $model->delete() : $model->forceFill($values)->save()
    ));
}
