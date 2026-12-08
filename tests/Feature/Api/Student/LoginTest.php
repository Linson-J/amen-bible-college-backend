<?php

use App\Enums\Role;

it('logs a student in and returns a student-ability token', function () {
    $s = makeStudent(['email' => 'joshua@test.org']);

    $this->postJson('/api/v1/student/auth/login', ['login' => 'joshua@test.org', 'password' => 'Passw0rd!x'])
        ->assertOk()->assertJsonStructure(['token', 'expires_at', 'must_change_password']);
});

it('also accepts phone as login', function () {
    $s = makeStudent();

    $this->postJson('/api/v1/student/auth/login', ['login' => $s->user->phone, 'password' => 'Passw0rd!x'])->assertOk();
});

it('rejects admin credentials on the student login', function () {
    makeAdmin(Role::Admin, ['email' => 'boss@test.org']);

    $this->postJson('/api/v1/student/auth/login', ['login' => 'boss@test.org', 'password' => 'Passw0rd!x'])
        ->assertStatus(401)->assertJsonPath('code', 'unauthenticated');
});

it('rejects student credentials on the admin login', function () {
    makeStudent(['email' => 'joshua@test.org']);

    $this->postJson('/api/v1/admin/auth/login', ['login' => 'joshua@test.org', 'password' => 'Passw0rd!x'])->assertStatus(401);
});

it('does not reveal whether an account exists', function () {
    makeStudent(['email' => 'joshua@test.org']);

    $a = $this->postJson('/api/v1/student/auth/login', ['login' => 'joshua@test.org', 'password' => 'wrong'])->json();
    $b = $this->postJson('/api/v1/student/auth/login', ['login' => 'nobody@test.org', 'password' => 'wrong'])->json();

    expect($a)->toEqual($b);
});

it('blocks inactive students', function () {
    makeStudent(['email' => 'joshua@test.org', 'status' => 'inactive']);

    $this->postJson('/api/v1/student/auth/login', ['login' => 'joshua@test.org', 'password' => 'Passw0rd!x'])
        ->assertStatus(403)->assertJsonPath('code', 'account_inactive');
});

it('forces a password change before other endpoints', function () {
    $s = makeStudent(['must_change_password' => true]);

    actingAsStudentToken($s)->getJson('/api/v1/student/me')->assertStatus(403)->assertJsonPath('code', 'password_change_required');

    actingAsStudentToken($s)->putJson('/api/v1/student/auth/password', [
        'current_password' => 'Passw0rd!x', 'password' => 'N3wPassword!', 'password_confirmation' => 'N3wPassword!',
    ])->assertOk();

    expect($s->user->fresh()->must_change_password)->toBeFalse();
});
