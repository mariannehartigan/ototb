<?php

namespace App\Http\Middleware;

use App\Support\BalanceSources;
use App\Support\UndoRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Notes what a save changes, so Undo can put it back (see UndoRecorder).
// Only saves by a signed-in person; not looking (GET).
class RecordUndo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->isMethodSafe()) {
            return $next($request);
        }

        // (Before: the account the save is for.)
        $accountId = activeAccountId();

        UndoRecorder::start();
        BalanceSources::forget();
        try {
            $response = $next($request);
        } catch (\Throwable $error) {
            UndoRecorder::finish($request->user()->id, null);
            throw $error;
        }

        // Refused (e.g. a box filled in wrongly): nothing was changed.
        $failed = $response->getStatusCode() >= 400
            || ($request->hasSession() && $request->session()->has('errors'));
        // Balance entries the app made: why (what this save did).
        if (! $failed) {
            BalanceSources::fill(UndoRecorder::currentLabel());
        }
        UndoRecorder::finish($request->user()->id, $failed ? null : $accountId);

        return $response;
    }
}
