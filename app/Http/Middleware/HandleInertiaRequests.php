<?php

namespace App\Http\Middleware;

use App\Support\ColorSpelling;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    // While an invitation link waits for them to sign in or make a login: the
    // invited email, and who invited them or the access they were given.
    private function pendingInvitation(Request $request): ?array
    {
        if ($request->user() || !$request->hasSession()) {
            return null;
        }
        $session = $request->session();

        // Already given access: they only need to sign in to see it.
        if ($accepted = $session->get('accepted_invitation')) {
            return ['email' => $session->get('invitation_email'), 'message' => $accepted['message']];
        }

        // Waiting for them to make a login with the invited email.
        $invitation = \App\Models\AccountInvitation::usable($session->get('pending_invitation'));
        return $invitation ? ['email' => $invitation->email, 'from' => $invitation->inviter?->name ?? 'Someone'] : null;
    }

    private function lastUndo(Request $request): ?array
    {
        if (! $request->user() || ! ($accountId = activeAccountId()) || activeAccountIsReadonly()) {
            return null;
        }
        $action = \App\Models\UndoAction::latestFor($request->user()->id, $accountId);

        return $action ? ['id' => $action->id, 'label' => $action->label, 'undoable' => $action->undoable] : null;
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
      return array_merge(parent::share($request), [
        'user' => $request->user() ? [
        'id' => $request->user()->id,
        'name' => $request->user()->name,
        'email' => $request->user()->email,
        // The colour their theme is made from (null: the green one).
        'theme_color' => $request->user()->theme_color,
        // The pattern behind the boxes (null: leaves).
        'background_pattern' => $request->user()->background_pattern,
        // How big it's drawn (null: small).
        'background_size' => $request->user()->background_size,
        // How strong its colours are (null: medium).
        'background_intensity' => $request->user()->background_intensity,
        // Their own backgrounds (Colours / Background's "Make your own").
        'custom_backgrounds' => \App\Models\CustomBackground::where('user_id', $request->user()->id)
          ->orderBy('id')->get()->map->forPage()->values(),
      ] : null,
        // A one-time message for the header (e.g. an invitation accepted).
        'notice' => fn () => $request->session()->get('notice'),
        // The person's latest change on this account that Undo would put
        // back, and the message after an undo.
        'lastUndo' => fn () => $this->lastUndo($request),
        'undoMessage' => fn () => $request->hasSession() ? $request->session()->get('undoMessage') : null,
        // Who invited them, while an invitation waits for them to sign in.
        'pendingInvitation' => fn () => $this->pendingInvitation($request),
        // "Color" or "Colour", by the country of their IP address (for the
        // avatar menu's Colours; see ColorSpelling).
        'colorSpelling' => fn () => $request->user() ? ColorSpelling::for($request) : 'Colour',
      ]);
    }
}
