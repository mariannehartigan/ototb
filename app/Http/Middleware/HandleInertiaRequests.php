<?php

namespace App\Http\Middleware;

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

    // Who invited them, while an invitation link waits for them to sign in.
    private function pendingInvitation(Request $request): ?array
    {
        if ($request->user() || !$request->hasSession()) {
            return null;
        }
        $invitation = \App\Models\AccountInvitation::usable($request->session()->get('pending_invitation'));
        return $invitation ? ['from' => $invitation->inviter?->name ?? 'Someone'] : null;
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
        'email' => $request->user()->email
      ] : null,
        // A one-time message for the header (e.g. an invitation accepted).
        'notice' => fn () => $request->session()->get('notice'),
        // Who invited them, while an invitation waits for them to sign in.
        'pendingInvitation' => fn () => $this->pendingInvitation($request),
      ]);
    }
}
