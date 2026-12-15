<?php

use App\Enums\PaymentRoute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function paymentBody(array $over = []): array
{
    return $over + [
        'route' => 'pastor', 'pastor_name' => 'Pastor John', 'amount' => '120.00', 'currency' => 'CHF',
        'method' => 'cash', 'note' => 'Handed to Pastor John after service', 'paid_on' => now()->toDateString(),
    ];
}

it('creates a cash payment without proof', function () {
    $s = makeStudent();

    $res = actingAsStudentToken($s)->postJson('/api/v1/student/payments', paymentBody())->assertCreated();

    expect($res->json('data.status'))->toBe('pending');
    expect($s->payments()->count())->toBe(1);
});

it('requires proof for non-cash methods', function () {
    $s = makeStudent();

    actingAsStudentToken($s)->postJson('/api/v1/student/payments', paymentBody(['method' => 'bank_transfer']))
        ->assertStatus(422)->assertJsonPath('code', 'validation_error')->assertJsonValidationErrors('proofs');
});

it('stores an uploaded proof on the private disk with a random name', function () {
    Storage::fake('local');
    $s = makeStudent();

    $res = actingAsStudentToken($s)->post('/api/v1/student/payments', paymentBody([
        'method' => 'bank_transfer', 'reference' => 'TX-1', 'bank_name' => 'SBI', 'account_holder' => 'A Student',
        'proofs' => [UploadedFile::fake()->image('my receipt.png', 100, 100)],
    ]), ['Accept' => 'application/json'])->assertCreated();

    $proof = $s->payments()->first()->proofs()->first();
    expect($proof->path)->not->toContain('receipt')->and($proof->mime)->toBe('image/jpeg');
    Storage::disk('local')->assertExists($proof->path);
    expect($res->json('data.proofs.0.uuid'))->toBe($proof->uuid);
});

it('validates amount, currency, date and pastor name', function () {
    $s = makeStudent();
    $t = actingAsStudentToken($s);

    $t->postJson('/api/v1/student/payments', paymentBody(['amount' => '0']))->assertJsonValidationErrors('amount');
    $t->postJson('/api/v1/student/payments', paymentBody(['currency' => 'USD']))->assertJsonValidationErrors('currency');
    $t->postJson('/api/v1/student/payments', paymentBody(['paid_on' => now()->addDay()->toDateString()]))->assertJsonValidationErrors('paid_on');
    $t->postJson('/api/v1/student/payments', paymentBody(['reference' => 'bad<script>']))->assertJsonValidationErrors('reference');

    // a pastor payment must name the pastor; the other two routes need no pastor
    $t->postJson('/api/v1/student/payments', paymentBody(['pastor_name' => null]))->assertJsonValidationErrors('pastor_name');
    foreach (['country_admin', 'account'] as $route) {
        $t->postJson('/api/v1/student/payments', paymentBody(['route' => $route, 'pastor_name' => null]))
            ->assertCreated()->assertJsonPath('data.route', $route)->assertJsonPath('data.pastor_name', null);
    }
    $t->postJson('/api/v1/student/payments', paymentBody(['route' => 'switzerland_admin']))->assertJsonValidationErrors('route');
});

it('is idempotent on Idempotency-Key', function () {
    $s = makeStudent();
    $key = (string) Str::uuid();
    $body = paymentBody();

    $a = actingAsStudentToken($s)->withHeader('Idempotency-Key', $key)->postJson('/api/v1/student/payments', $body)->assertCreated();
    $b = actingAsStudentToken($s)->withHeader('Idempotency-Key', $key)->postJson('/api/v1/student/payments', $body)->assertOk();

    expect($b->json('data.uuid'))->toBe($a->json('data.uuid'))->and($s->payments()->count())->toBe(1);
});

it('rate limits to 10 payments per hour', function () {
    $s = makeStudent();
    $body = paymentBody();

    foreach (range(1, 10) as $i) {
        actingAsStudentToken($s)->postJson('/api/v1/student/payments', $body)->assertCreated();
    }
    actingAsStudentToken($s)->postJson('/api/v1/student/payments', $body)->assertStatus(429);
});

it("only lets me resubmit my own rejected payment", function () {
    $s = makeStudent();
    $other = makeStudent();
    $rejected = makePayment($other, ['status' => 'rejected']);

    actingAsStudentToken($s)->postJson('/api/v1/student/payments', paymentBody(['resubmission_of_uuid' => $rejected->uuid]))->assertStatus(422);
});
