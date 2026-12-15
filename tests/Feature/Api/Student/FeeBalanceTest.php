<?php

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function enrolledWithFee($student, ?string $fee = '1000', string $currency = 'CHF'): Enrollment
{
    $course = makeCourse(['fee_currency' => $currency]);

    return Enrollment::create([
        'student_id' => $student->id, 'course_id' => $course->id, 'start_date' => '2027-01-10',
        'expected_end_date' => '2027-07-10', 'status' => EnrollmentStatus::Active, 'agreed_fee' => $fee, 'currency' => $currency,
    ]);
}

function payFor(Enrollment $e, array $over = [])
{
    return actingAsStudentToken($e->student)->postJson('/api/v1/student/payments', paymentBody($over + [
        'enrollment_uuid' => $e->uuid, 'amount' => '300.00',
    ]));
}

it('detects a partial payment and shows the balance and history', function () {
    $s = makeStudent();
    $e = enrolledWithFee($s);

    $res = payFor($e)->assertCreated();
    expect($res->json('data.is_partial'))->toBeTrue()
        ->and($res->json('data.fee.pending'))->toBe('300.00')->and($res->json('data.fee.outstanding'))->toBe('700.00');

    // pending money does not reduce the balance until an admin approves it
    $fees = actingAsStudentToken($s)->getJson('/api/v1/student/fees')->assertOk();
    expect($fees->json('data.0.fee.balance'))->toBe('1000.00')->and($fees->json('data.0.payments'))->toHaveCount(1);

    $p = $s->payments()->first();
    actingAsAdminToken(makeAdmin())->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertOk();

    $fee = actingAsStudentToken($s)->getJson('/api/v1/student/fees')->json('data.0.fee');
    expect($fee['paid'])->toBe('300.00')->and($fee['balance'])->toBe('700.00')->and($fee['status'])->toBe('partial');

    actingAsStudentToken($s)->getJson('/api/v1/student/enrollments')->assertJsonPath('data.0.fee.balance', '700.00');
});

it('marks the course paid once approved payments cover the agreed fee', function () {
    $s = makeStudent();
    $e = enrolledWithFee($s, '600');
    $admin = makeAdmin();

    foreach (['300.00', '300.00'] as $amount) {
        payFor($e, ['amount' => $amount])->assertCreated();
    }
    foreach ($s->payments()->get() as $p) {
        actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertOk();
    }

    actingAsStudentToken($s)->getJson('/api/v1/student/fees')
        ->assertJsonPath('data.0.fee.balance', '0.00')->assertJsonPath('data.0.fee.status', 'paid');
});

it('refuses a payment bigger than the balance still to pay (pending included)', function () {
    $s = makeStudent();
    $e = enrolledWithFee($s, '500');

    payFor($e, ['amount' => '300.00'])->assertCreated();
    payFor($e, ['amount' => '250.00'])->assertStatus(422)->assertJsonPath('code', 'amount_exceeds_balance');
    payFor($e, ['amount' => '200.00'])->assertCreated();
});

it('refuses another currency than the course is agreed in', function () {
    $s = makeStudent();
    $e = enrolledWithFee($s, '500', 'EUR');

    payFor($e, ['currency' => 'CHF'])->assertStatus(422)->assertJsonValidationErrors('currency');
});

it('shows no balance when the office has not agreed a fee yet', function () {
    $s = makeStudent();
    $e = enrolledWithFee($s, null);

    payFor($e)->assertCreated()->assertJsonPath('data.is_partial', false)->assertJsonPath('data.fee.status', 'not_set');
});

it('asks for notes on cash, a UPI id on UPI, and bank details on bank transfer', function () {
    Storage::fake('local');
    $s = makeStudent();
    $t = actingAsStudentToken($s);
    $proof = fn () => ['proofs' => [UploadedFile::fake()->image('p.png', 50, 50)]];

    $t->postJson('/api/v1/student/payments', paymentBody(['note' => null]))->assertJsonValidationErrors('note');

    $t->post('/api/v1/student/payments', paymentBody(['method' => 'upi']) + $proof(), ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('upi_id');
    $t->post('/api/v1/student/payments', paymentBody(['method' => 'upi', 'upi_id' => 'not a upi']) + $proof(), ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('upi_id');
    $t->post('/api/v1/student/payments', paymentBody(['method' => 'upi', 'upi_id' => 'asha@okhdfc']) + $proof(), ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.upi_id', 'asha@okhdfc')->assertJsonPath('data.bank_name', null);

    $t->post('/api/v1/student/payments', paymentBody(['method' => 'bank_transfer']) + $proof(), ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['bank_name', 'account_holder']);
    $t->post('/api/v1/student/payments', paymentBody(['method' => 'bank_transfer', 'bank_name' => 'SBI', 'account_holder' => 'Asha K', 'account_last4' => '4321', 'upi_id' => 'ignored@upi']) + $proof(), ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.bank_name', 'SBI')->assertJsonPath('data.account_last4', '4321')->assertJsonPath('data.upi_id', null);
});

it('never lets a student set a payment status', function () {
    $s = makeStudent();

    $res = actingAsStudentToken($s)->postJson('/api/v1/student/payments', paymentBody(['status' => 'approved']))->assertCreated();

    expect($res->json('data.status'))->toBe('pending');
});
