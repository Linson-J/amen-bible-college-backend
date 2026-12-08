<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Account is inactive.', 'code' => 'account_inactive'], 403);
            }
            Auth::guard('web')->logout();

            return redirect()->route('admin.login')->withErrors(['email' => 'Account is inactive.']);
        }

        return $next($request);
    }
}
