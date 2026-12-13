<?php

namespace Sachin\PulseApi\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes Laravel render errors (401, 403, 404, 422, 500) as JSON even when
 * the client forgot the "Accept: application/json" header. Without this,
 * a failed validation would redirect back like a web form.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
