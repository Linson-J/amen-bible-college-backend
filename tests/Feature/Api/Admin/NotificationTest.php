<?php

use App\Notifications\PaymentDecided;
use Illuminate\Support\Facades\Notification;

it('notifies the student on approved and rejected', function () {
    Notification::fake();
    $admin = makeAdmin();
    $s = makeStudent();
    $a = makePayment($s);
    $r = makePayment($s);

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$a->uuid}/status", ['status' => 'approved'])->assertOk();
    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$r->uuid}/status", ['status' => 'rejected', 'reason' => 'No'])->assertOk();

    Notification::assertSentToTimes($s->user, PaymentDecided::class, 2);
});

it('does NOT notify the student for received_by_pastor', function () {
    Notification::fake();
    $admin = makeAdmin();
    $s = makeStudent();
    $p = makePayment($s);

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'received_by_pastor'])->assertOk();

    Notification::assertNothingSent();

    // ...and the later decision is the first thing the student is told
    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertOk();
    Notification::assertSentToTimes($s->user, PaymentDecided::class, 1);
});

it('does not notify when a super admin corrects approved -> rejected? yes: student-visible change', function () {
    Notification::fake();
    $super = makeAdmin(\App\Enums\Role::SuperAdmin);
    $s = makeStudent();
    $p = makePayment($s, ['status' => 'approved']);

    actingAsAdminToken($super)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'rejected', 'reason' => 'Dup'])->assertOk();

    Notification::assertSentToTimes($s->user, PaymentDecided::class, 1);
});

it('stores the in-app notification and exposes it to the student', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    $p = makePayment($s);

    actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertOk();

    actingAsStudentToken($s)->getJson('/api/v1/student/notifications')->assertOk()->assertJsonPath('data.0.title', 'Payment approved');
});
