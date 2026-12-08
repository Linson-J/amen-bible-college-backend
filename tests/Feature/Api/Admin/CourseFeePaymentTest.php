<?php

use App\Enums\DurationUnit;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Notifications\PaymentDecided;
use Illuminate\Support\Facades\Notification;

function assignVia($admin, $student, $course, array $extra = [])
{
    return actingAsAdminToken($admin)->postJson("/api/v1/admin/students/{$student->uuid}/enrollments", [
        'course_uuid' => $course->uuid, 'start_date' => '2027-01-10',
    ] + $extra);
}

it('creates a pending course-fee payment when a course with a fee is assigned', function () {
    $admin = makeAdmin();
    $s = makeStudent();

    assignVia($admin, $s, makeCourse(['title' => 'Diploma', 'fee_amount' => 900]))->assertCreated();

    $p = Payment::where('student_id', $s->id)->firstOrFail();
    expect($p->origin)->toBe('enrollment')->and($p->status)->toBe(PaymentStatus::Submitted)
        ->and((string) $p->amount)->toBe('900.00')->and($p->route)->toBeNull()->and($p->enrollment_id)->not->toBeNull();

    // it is listed for the admin, with its internal status
    actingAsAdminToken($admin)->getJson('/api/v1/admin/payments?status=submitted')->assertOk()
        ->assertJsonPath('data.0.origin', 'enrollment')->assertJsonPath('data.0.status', 'submitted');
});

it('creates no payment when the fee is empty or zero', function () {
    $admin = makeAdmin();
    $s = makeStudent();

    assignVia($admin, $s, makeCourse(['fee_amount' => null]))->assertCreated();
    assignVia($admin, $s, makeCourse(['fee_amount' => 500]), ['agreed_fee' => 0])->assertCreated();

    expect(Payment::where('student_id', $s->id)->count())->toBe(0);
});

it('lets the admin approve or reject the course-fee payment, without notifying the student', function () {
    Notification::fake();
    $admin = makeAdmin();
    $s = makeStudent();
    assignVia($admin, $s, makeCourse());
    $p = Payment::where('student_id', $s->id)->firstOrFail();

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])
        ->assertOk()->assertJsonPath('data.status', 'approved');

    Notification::assertNothingSent();
    $this->assertDatabaseHas('payment_status_histories', ['payment_id' => $p->id, 'to_status' => 'approved']);
});

it('cannot be marked received_by_pastor (it has no pastor route)', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    assignVia($admin, $s, makeCourse());
    $p = Payment::where('student_id', $s->id)->firstOrFail();

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'received_by_pastor'])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_status_transition');
});

it('never shows the auto course-fee row to the student', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    assignVia($admin, $s, makeCourse());
    $p = Payment::where('student_id', $s->id)->firstOrFail();

    actingAsStudentToken($s)->getJson('/api/v1/student/payments')->assertOk()->assertJsonCount(0, 'data');
    actingAsStudentToken($s)->getJson("/api/v1/student/payments/{$p->uuid}")->assertNotFound();
});

it('lets an admin change the course, which updates dates, currency and the pending fee row', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $first = makeCourse(['fee_amount' => 500]);
    $second = makeCourse(['fee_amount' => 1200, 'fee_currency' => 'EUR', 'duration_value' => 2, 'duration_unit' => DurationUnit::Years]);
    $uuid = assignVia($admin, $s, $first)->json('data.uuid');

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/enrollments/{$uuid}", ['course_uuid' => $second->uuid])
        ->assertOk()->assertJsonPath('data.course_uuid', $second->uuid)
        ->assertJsonPath('data.expected_end_date', '2029-01-10')->assertJsonPath('data.agreed_fee', '1200.00');

    $fee = Payment::where('student_id', $s->id)->firstOrFail();
    expect((string) $fee->amount)->toBe('1200.00')->and($fee->currency)->toBe('EUR')->and(Payment::count())->toBe(1);
});

it('does not rewrite a fee payment that is already decided', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $uuid = assignVia($admin, $s, makeCourse(['fee_amount' => 500]))->json('data.uuid');
    $fee = Payment::where('student_id', $s->id)->firstOrFail();
    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$fee->uuid}/status", ['status' => 'approved'])->assertOk();

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/enrollments/{$uuid}", ['agreed_fee' => 999])->assertOk();

    expect((string) $fee->fresh()->amount)->toBe('500.00');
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
    $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('Course fee');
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
