<?php

use App\Enums\DurationUnit;

it('assigns a course and computes the end date from the duration', function (DurationUnit $unit, int $value, string $start, string $end) {
    $admin = makeAdmin();
    $s = makeStudent();
    $course = makeCourse(['duration_value' => $value, 'duration_unit' => $unit, 'fee_amount' => 900]);

    actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$s->uuid}/enrollments", [
        'course_uuid' => $course->uuid, 'start_date' => $start,
    ])->assertCreated()->assertJsonPath('data.expected_end_date', $end);
    expect((string) \App\Models\Enrollment::firstOrFail()->agreed_fee)->toBe('900.00');
})->with([
    [DurationUnit::Weeks, 6, '2027-01-04', '2027-02-15'],
    [DurationUnit::Months, 18, '2027-01-10', '2028-07-10'],
    [DurationUnit::Years, 3, '2027-01-10', '2030-01-10'],
    [DurationUnit::Days, 10, '2027-01-10', '2027-01-20'],
]);

it('blocks a duplicate active enrollment', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $course = makeCourse();
    $body = ['course_uuid' => $course->uuid, 'start_date' => '2027-01-10'];

    actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$s->uuid}/enrollments", $body)->assertCreated();
    actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$s->uuid}/enrollments", $body)->assertStatus(422);
});

it('allows an admin to override the agreed fee', function () {
    $admin = makeAdmin();
    $s = makeStudent();

    actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$s->uuid}/enrollments", [
        'course_uuid' => makeCourse()->uuid, 'start_date' => '2027-01-10', 'agreed_fee' => 250,
    ])->assertCreated();

    expect((string) \App\Models\Enrollment::firstOrFail()->agreed_fee)->toBe('250.00'); // stored, but never shown in the admin
});

it('forbids a student token from assigning courses', function () {
    $s = makeStudent();

    actingAsStudentToken($s)->postJson("/api/v1/admin/students/{$s->uuid}/enrollments", [
        'course_uuid' => makeCourse()->uuid, 'start_date' => '2027-01-10',
    ])->assertStatus(403);
});
