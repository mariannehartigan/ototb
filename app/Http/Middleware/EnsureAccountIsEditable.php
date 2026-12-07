<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks changes while the active account is read only for the logged-in user.
 */
class EnsureAccountIsEditable
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(activeAccountIsReadonly(), 403, 'This account is read only.');

        return $next($request);
    }
}
