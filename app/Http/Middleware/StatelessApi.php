<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The mobile apps authenticate with Sanctum bearer tokens, so API requests need no session.
 * Switch the session driver to the in-memory "array" driver for these requests so nothing
 * is read from or written to Redis or the database for sessions.
 */
class StatelessApi
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['session.driver' => 'array']);

        return $next($request);
    }
}
