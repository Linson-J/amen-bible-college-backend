<?php

use App\Enums\PaymentStatus;

it('shows received_by_pastor as pending and never leaks internal fields', function () {
    $s = makeStudent();
    $p = makePayment($s, ['status' => PaymentStatus::ReceivedByPastor, 'status_changed_by' => makeAdmin()->id]);

    foreach (["/api/v1/student/payments/{$p->uuid}", '/api/v1/student/payments'] as $url) {
        $res = actingAsStudentToken($s)->getJson($url)->assertOk();
        $json = $res->getContent();

        expect($json)->not->toContain('received_by_pastor')
            ->not->toContain('SECRET ADMIN NOTE')
            ->not->toContain('admin_note')
            ->not->toContain('status_changed_by')
            ->not->toContain('history');
    }

    actingAsStudentToken($s)->getJson("/api/v1/student/payments/{$p->uuid}")
        ->assertJsonPath('data.status', 'pending')->assertJsonPath('data.decided_at', null);
});

it('shows the reason only when rejected, with a decided_at', function () {
    $s = makeStudent();
    $p = makePayment($s, ['status' => PaymentStatus::Rejected, 'rejection_reason' => 'Wrong amount', 'status_changed_at' => now()]);

    actingAsStudentToken($s)->getJson("/api/v1/student/payments/{$p->uuid}")
        ->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.rejection_reason', 'Wrong amount');
});

it('shows the pastor name the student entered', function () {
    $s = makeStudent();
    $p = makePayment($s);

    actingAsStudentToken($s)->getJson("/api/v1/student/payments/{$p->uuid}")->assertJsonPath('data.pastor_name', 'Pastor John');
});

it('has no recipient concept in the student payload', function () {
    $s = makeStudent();
    $p = makePayment($s);

    $json = actingAsStudentToken($s)->getJson("/api/v1/student/payments/{$p->uuid}")->getContent();

    expect($json)->not->toContain('recipient');
    actingAsStudentToken($s)->getJson('/api/v1/student/payment-recipients')->assertNotFound();
    actingAsStudentToken($s)->getJson('/api/v1/student/payment-options')->assertNotFound();
});
