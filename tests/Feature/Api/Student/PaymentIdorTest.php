<?php

use App\Models\PaymentProof;

it("returns 404 for another student's payment and proof", function () {
    $a = makeStudent();
    $b = makeStudent();
    $p = makePayment($b);
    $proof = PaymentProof::create([
        'payment_id' => $p->id, 'disk' => 'local', 'path' => 'x.jpg', 'mime' => 'image/jpeg', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64),
    ]);

    actingAsStudentToken($a)->getJson("/api/v1/student/payments/{$p->uuid}")->assertNotFound();
    actingAsStudentToken($a)->getJson("/api/v1/student/payments/{$p->uuid}/proofs/{$proof->uuid}")->assertNotFound();

    // owner gets a signed URL
    actingAsStudentToken($b)->getJson("/api/v1/student/payments/{$p->uuid}/proofs/{$proof->uuid}")
        ->assertOk()->assertJsonStructure(['data' => ['url', 'expires_in']]);
});

it('never lists another student payments', function () {
    $a = makeStudent();
    $b = makeStudent();
    makePayment($b);

    actingAsStudentToken($a)->getJson('/api/v1/student/payments')->assertOk()->assertJsonCount(0, 'data');
});

it('rejects unsigned proof URLs', function () {
    $p = makePayment(makeStudent());
    $proof = PaymentProof::create([
        'payment_id' => $p->id, 'disk' => 'local', 'path' => 'x.jpg', 'mime' => 'image/jpeg', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64),
    ]);

    $this->get('/proofs/'.$proof->uuid)->assertStatus(403);
});
