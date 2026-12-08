<?php

use Illuminate\Support\Facades\Route;

it('returns 403 for a student token on every /api/v1/admin route', function () {
    $s = makeStudent();
    $token = $s->user->createToken('t', ['student'])->plainTextToken;

    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1/admin/') && ! str_ends_with($r->uri(), 'auth/login'));
    expect($routes->count())->toBeGreaterThan(20);

    foreach ($routes as $route) {
        $uri = preg_replace('/\{[^}]+\}/', (string) Str::uuid(), $route->uri());
        $method = $route->methods()[0];

        $this->withToken($token)->json($method, '/'.$uri)->assertStatus(403);
    }
});

it('returns 403 for an admin token on student routes', function () {
    $admin = makeAdmin();

    actingAsAdminToken($admin)->getJson('/api/v1/student/payments')->assertStatus(403);
});

it('returns 403 when a student-ability token belongs to an admin user (ability AND role)', function () {
    $admin = makeAdmin();
    $token = $admin->createToken('t', ['student'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertStatus(403);
    $this->withToken($token)->getJson('/api/v1/student/me')->assertStatus(403);
});

it('returns 401 for missing, invalid and expired tokens', function () {
    $s = makeStudent();
    $expired = $s->user->createToken('t', ['student'], now()->subMinute())->plainTextToken;

    $this->getJson('/api/v1/student/me')->assertStatus(401)->assertJsonPath('code', 'unauthenticated');
    $this->withToken('bogus')->getJson('/api/v1/student/me')->assertStatus(401);
    $this->withToken($expired)->getJson('/api/v1/student/me')->assertStatus(401);
});

it('issues student tokens for 30 days and admin tokens for 12 hours', function () {
    makeStudent(['email' => 's@test.org']);
    makeAdmin(\App\Enums\Role::Admin, ['email' => 'a@test.org']);

    $this->postJson('/api/v1/student/auth/login', ['login' => 's@test.org', 'password' => 'Passw0rd!x']);
    $this->postJson('/api/v1/admin/auth/login', ['login' => 'a@test.org', 'password' => 'Passw0rd!x']);

    $tokens = \Laravel\Sanctum\PersonalAccessToken::all()->keyBy(fn ($t) => $t->abilities[0]);
    expect((int) round(now()->diffInHours($tokens['admin']->expires_at)))->toBe(12)
        ->and((int) round(now()->diffInDays($tokens['student']->expires_at)))->toBe(30);
});
