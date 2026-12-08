<?php

use App\Enums\Role;
use App\Models\User;

it('creates a student whose first password is their date of birth as DDMMYYYY', function () {
    $admin = makeAdmin();
    $course = makeCourse();

    $res = actingAsAdminToken($admin)->postJson('/api/v1/admin/students', [
        'name' => 'Joshua Benjamin', 'email' => 'joshua.b@email.com', 'phone' => '+41791234567',
        'date_of_birth' => '2000-01-09', 'course_uuid' => $course->uuid, 'start_date' => '2027-01-10',
    ])->assertCreated();

    $user = User::where('email', 'joshua.b@email.com')->first();

    expect($res->json('temporary_password'))->toBe('09012000')
        ->and(password_verify('09012000', $user->password))->toBeTrue()
        ->and($user->password)->not->toBe('09012000')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole('student'))->toBeTrue()
        ->and($res->json('data.student_code'))->toStartWith('ABC-');

    // the student can log in with it right away
    $this->postJson('/api/v1/student/auth/login', ['login' => 'joshua.b@email.com', 'password' => '09012000'])->assertOk();

    // never written to the audit log
    expect(\App\Models\AuditLog::all()->toJson())->not->toContain('09012000');
});

it('uses the agreed fee given at creation for the assigned course and its fee payment', function () {
    $admin = makeAdmin();
    $course = makeCourse(['fee_amount' => 900]);

    actingAsAdminToken($admin)->postJson('/api/v1/admin/students', [
        'name' => 'Discounted', 'email' => 'disc@test.org', 'date_of_birth' => '2000-01-09',
        'course_uuid' => $course->uuid, 'start_date' => '2027-01-10', 'agreed_fee' => '600',
    ])->assertCreated();

    $s = \App\Models\Student::latest('id')->first();
    expect((string) $s->enrollments()->first()->agreed_fee)->toBe('600.00')
        ->and((string) $s->payments()->first()->amount)->toBe('600.00');
});

it('requires a date of birth because it becomes the password', function () {
    actingAsAdminToken(makeAdmin())->postJson('/api/v1/admin/students', ['name' => 'No DOB', 'email' => 'nodob@test.org'])
        ->assertStatus(422)->assertJsonValidationErrors('date_of_birth');
});

it('builds an international phone number from the chosen country and a local number', function () {
    $admin = makeAdmin();

    foreach ([
        ['CH', '079 123 45 67', '+41791234567'],
        ['IN', '98765 43210', '+919876543210'],
        ['GB', '07911 123456', '+447911123456'],
    ] as $i => [$iso, $local, $expected]) {
        $res = actingAsAdminToken($admin)->postJson('/api/v1/admin/students', [
            'name' => "Student $i", 'country_iso' => $iso, 'phone' => $local, 'date_of_birth' => '1999-12-31',
        ])->assertCreated();

        expect(User::where('phone', $expected)->exists())->toBeTrue();
        expect($res->json('temporary_password'))->toBe('31121999');
    }

    expect(\App\Models\Student::where('country', 'India')->exists())->toBeTrue();
});

it('rejects a phone number with no country code', function () {
    actingAsAdminToken(makeAdmin())->postJson('/api/v1/admin/students', [
        'name' => 'Bare', 'phone' => '0791234567', 'date_of_birth' => '1999-12-31',
    ])->assertStatus(422)->assertJsonValidationErrors('phone');
});

it('lists the countries with dial codes in the add-student form', function () {
    $this->actingAs(makeAdmin())->get('/admin/students/create')->assertOk()
        ->assertSee('Switzerland (+41)')->assertSee('India (+91)')->assertSee('DDMMYYYY');
});

it('forbids students from creating students', function () {
    $s = makeStudent();

    actingAsStudentToken($s)->postJson('/api/v1/admin/students', ['name' => 'x', 'email' => 'x@x.org'])->assertStatus(403);
});

it('requires email or phone and unique values', function () {
    $admin = makeAdmin();
    makeStudent(['email' => 'dup@test.org']);

    actingAsAdminToken($admin)->postJson('/api/v1/admin/students', ['name' => 'No contact', 'date_of_birth' => '1999-12-31'])->assertStatus(422);
    actingAsAdminToken($admin)->postJson('/api/v1/admin/students', ['name' => 'Dup', 'email' => 'dup@test.org', 'date_of_birth' => '1999-12-31'])->assertJsonValidationErrors('email');
});

it('deactivating a student revokes their tokens', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $s->user->createToken('t', ['student']);

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/students/{$s->uuid}/status", ['status' => 'inactive'])->assertOk();

    expect($s->user->tokens()->count())->toBe(0)->and($s->user->fresh()->isActive())->toBeFalse();
});

it('resets the password back to the date of birth (DDMMYYYY)', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $s->update(['date_of_birth' => '1985-03-07']);

    $res = actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$s->uuid}/reset-password")->assertOk();

    expect($res->json('temporary_password'))->toBe('07031985')
        ->and($s->user->fresh()->must_change_password)->toBeTrue()
        ->and(password_verify('07031985', $s->user->fresh()->password))->toBeTrue();
});

it('searches students by name, code and phone', function () {
    $admin = makeAdmin();
    $s = makeStudent(['name' => 'Zacharias Unique']);

    foreach (['Zacharias', $s->student_code, $s->user->phone] as $q) {
        actingAsAdminToken($admin)->getJson('/api/v1/admin/search?q='.urlencode($q))
            ->assertOk()->assertJsonPath('data.students.0.uuid', $s->uuid);
    }
});
