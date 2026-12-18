<?php

use App\Enums\DurationUnit;
use App\Models\Payment;

function assignVia($admin, $student, $course, array $extra = [])
{
    return actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$student->uuid}/enrollments", [
        'course_uuid' => $course->uuid, 'start_date' => '2027-01-10',
    ] + $extra);
}

it('charges the full course fee when a course is assigned', function () {
    $admin = makeAdmin();
    $s = makeStudent();

    $res = assignVia($admin, $s, makeCourse(['title' => 'Diploma', 'fee_amount' => 900]))->assertCreated();

    // the whole course fee is owed, and nothing is created in Payments
    expect(Payment::where('student_id', $s->id)->count())->toBe(0)
        ->and((string) \App\Models\Enrollment::firstOrFail()->agreed_fee)->toBe('900.00');
    actingAsStudentToken($s)->getJson('/api/v1/student/fees')->assertOk()
        ->assertJsonPath('data.0.fee.agreed', '900.00')->assertJsonPath('data.0.fee.balance', '900.00')
        ->assertJsonPath('data.0.fee.outstanding', '900.00')->assertJsonPath('data.0.fee.status', 'unpaid');
});

it('only owes what the admin explicitly agreed', function () {
    $admin = makeAdmin();
    $s = makeStudent();

    assignVia($admin, $s, makeCourse(['fee_amount' => 900]), ['agreed_fee' => 250])->assertCreated();

    expect(Payment::where('student_id', $s->id)->count())->toBe(0);
    actingAsStudentToken($s)->getJson('/api/v1/student/fees')->assertOk()
        ->assertJsonPath('data.0.fee.agreed', '250.00')->assertJsonPath('data.0.fee.balance', '250.00')
        ->assertJsonPath('data.0.fee.status', 'unpaid');
});

it('lets an admin change the course, which updates dates, currency and the fee', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $first = makeCourse(['fee_amount' => 500]);
    $second = makeCourse(['fee_amount' => 1200, 'fee_currency' => 'EUR', 'duration_value' => 2, 'duration_unit' => DurationUnit::Years]);
    $uuid = assignVia($admin, $s, $first, ['agreed_fee' => 300])->json('data.uuid');

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/enrollments/{$uuid}", ['course_uuid' => $second->uuid])
        ->assertOk()->assertJsonPath('data.course_uuid', $second->uuid)
        ->assertJsonPath('data.expected_end_date', '2029-01-10')->assertJsonMissingPath('data.agreed_fee');

    // the fee follows the new course unless the admin typed one
    expect(Payment::count())->toBe(0)->and((string) \App\Models\Enrollment::firstOrFail()->agreed_fee)->toBe('1200.00');
});

it('refuses to move an enrollment onto a course the student already has active', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $a = makeCourse();
    $b = makeCourse();
    assignVia($admin, $s, $a)->assertCreated();
    $uuidB = assignVia($admin, $s, $b)->json('data.uuid');

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/enrollments/{$uuidB}", ['course_uuid' => $a->uuid])->assertStatus(422);
});

it('edits an assigned course from the web admin', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $first = makeCourse(['title' => 'First']);
    $second = makeCourse(['title' => 'Second', 'fee_amount' => 750]);
    $e = app(\App\Services\EnrollmentService::class)->assign($s, $first, $admin, '2027-01-10');

    $this->actingAs($admin)->get("/admin/enrollments/{$e->uuid}/edit")->assertOk()->assertSee('First')->assertSee('Second');
    $this->actingAs($admin)->get("/admin/students/{$s->uuid}")->assertSee("/admin/enrollments/{$e->uuid}/edit", false);

    $this->actingAs($admin)->put("/admin/enrollments/{$e->uuid}", [
        'course_uuid' => $second->uuid, 'status' => 'active', 'start_date' => '2027-02-01', 'expected_end_date' => '', 'agreed_fee' => '750',
    ])->assertRedirect(route('admin.students.show', $s));

    expect($e->fresh()->course_id)->toBe($second->id)->and($e->fresh()->expected_end_date->toDateString())->toBe('2027-08-01');
});

it('lets the admin withdraw or complete a course from the web form', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $e = app(\App\Services\EnrollmentService::class)->assign($s, makeCourse(), $admin, '2027-01-10');

    $this->actingAs($admin)->put("/admin/enrollments/{$e->uuid}", [
        'course_uuid' => $e->course->uuid, 'status' => 'withdrawn', 'start_date' => '2027-01-10',
    ])->assertSessionHasNoErrors();

    expect($e->fresh()->status->value)->toBe('withdrawn');
});

it('does not show agreed fees anywhere in the admin', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $course = makeCourse(['title' => 'Hidden Fee Course']);
    $uuid = assignVia($admin, $s, $course, ['agreed_fee' => 4321])->assertCreated()->assertJsonMissingPath('data.agreed_fee')->json('data.uuid');

    actingAsAdminToken($admin)->getJson("/api/v1/admin/students/{$s->uuid}")->assertOk()->assertJsonMissingPath('data.enrollments.0.agreed_fee');
    actingAsAdminToken($admin)->patchJson("/api/v1/admin/enrollments/{$uuid}", ['notes' => 'x'])->assertOk()->assertJsonMissingPath('data.agreed_fee');
    $this->actingAs($admin)->get("/admin/students/{$s->uuid}")->assertOk()->assertSee('Hidden Fee Course')->assertDontSee('4321')->assertDontSee('4,321');
});

it('filters the dashboard by course and lists pending payments per course', function () {
    $admin = makeAdmin();
    $a = makeCourse(['title' => 'Alpha Course']);
    $b = makeCourse(['title' => 'Beta Course']);
    $s1 = makeStudent();
    $s2 = makeStudent();
    $ea = app(\App\Services\EnrollmentService::class)->assign($s1, $a, $admin, '2027-01-10');
    $eb = app(\App\Services\EnrollmentService::class)->assign($s2, $b, $admin, '2027-01-10');
    makePayment($s1, ['enrollment_id' => $ea->id, 'amount' => '100.00']);
    makePayment($s1, ['enrollment_id' => $ea->id, 'amount' => '50.00']);
    makePayment($s2, ['enrollment_id' => $eb->id, 'amount' => '70.00']);

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('Pending payments by course')->assertSee('Alpha Course')->assertSee('Beta Course')->assertSee('150.00 CHF');

    $this->actingAs($admin)->get('/admin?course='.$a->uuid)->assertOk()
        ->assertSee('Alpha Course')->assertDontSee('70.00 CHF');

    $this->actingAs($admin)->get('/admin/payments?pending=1&course_uuid='.$b->uuid)->assertOk()->assertSee('70.00 CHF')->assertDontSee('100.00 CHF');

    $json = actingAsAdminToken($admin)->getJson('/api/v1/admin/dashboard')->assertOk()->json('data.pending_by_course');
    expect(collect($json)->firstWhere('course', 'Alpha Course')['count'])->toBe(2);
});
