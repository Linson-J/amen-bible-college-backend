<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StatelessApi;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Vercel's proxy: trust X-Forwarded-* so HTTPS, host and signed URLs are correct.
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        // API is token-only: force the in-memory session driver so it never hits Redis or MySQL.
        $middleware->api(prepend: [StatelessApi::class]);
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'roles' => EnsureRole::class,
            'password.changed' => ForcePasswordChange::class,
            '2fa' => EnsureTwoFactor::class,
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        ]);
        // Authorization middleware must run BEFORE route-model binding, otherwise a
        // forbidden caller gets a 404/403 difference that leaks which resources exist.
        foreach ([ForcePasswordChange::class, EnsureRole::class, \Laravel\Sanctum\Http\Middleware\CheckAbilities::class, EnsureUserIsActive::class] as $m) {
            $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: $m);
        }
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $r) => $r->is('api/*') || $r->expectsJson();

        $exceptions->render(function (ValidationException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'code' => 'validation_error',
                    'errors' => $e->errors(),
                ], 422);
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json(['message' => 'Unauthenticated.', 'code' => 'unauthenticated'], 401);
            }
        });
        $exceptions->render(function (AuthorizationException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json(['message' => 'Forbidden.', 'code' => 'forbidden'], 403);
            }
        });
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json(['message' => 'Not found.', 'code' => 'not_found'], 404);
            }
        });
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json(['message' => 'Too many requests.', 'code' => 'too_many_requests'], 429, $e->getHeaders());
            }
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $r) use ($isApi) {
            if ($isApi($r) && $e->getStatusCode() === 403) {
                return response()->json(['message' => 'Forbidden.', 'code' => 'forbidden'], 403);
            }
        });
        $exceptions->render(function (\Throwable $e, Request $r) use ($isApi) {
            if ($isApi($r) && ! config('app.debug') && ! $e instanceof HttpExceptionInterface
                && ! $e instanceof \App\Exceptions\ApiException) {
                return response()->json(['message' => 'Server error.', 'code' => 'server_error'], 500);
            }
        });
    })->create();
