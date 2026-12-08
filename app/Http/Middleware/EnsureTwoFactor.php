<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** If the admin has TOTP enabled, the session must have passed the 2FA challenge. */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->two_factor_secret && ! $request->session()->get('two_factor_passed')) {
            return redirect()->route('admin.2fa.show');
        }

        return $next($request);
    }
}
