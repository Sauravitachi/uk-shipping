<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHorizonAccess
{
    /**
     * Allow only Admin and Dispatcher users to access Horizon.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->canAccessHorizon()) {
            abort(403, 'Forbidden.');
        }

        return $next($request);
    }
}
