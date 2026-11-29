<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer accounts need the session cookie, which Sanctum only starts for
 * requests from the storefront's own addresses (SANCTUM_STATEFUL_DOMAINS).
 * Anything else is refused before it can create an account or send an SMS.
 */
class RequireStorefrontSession
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            Log::warning('Account request from an address not in SANCTUM_STATEFUL_DOMAINS.', [
                'origin' => $request->headers->get('origin') ?? $request->headers->get('referer'),
                'path' => $request->path(),
            ]);

            return response()->json([
                'message' => 'Please refresh the page and try again.',
            ], 403);
        }

        return $next($request);
    }
}
