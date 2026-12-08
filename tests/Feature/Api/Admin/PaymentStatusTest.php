<?php

use App\Enums\PaymentRoute;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\PaymentStatusHistory;

function patchStatus($admin, $payment, array $body)
{
    return actingAsAdminToken($admin)->patchJson("/api/v1/admin/payments/{$payment->uuid}/status", $body);
}

it('allows the happy paths and writes a history row each time', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent());

    patchStatus($admin, $p, ['status' => 'received_by_pastor', 'admin_note' => 'cash seen'])->assertOk()->assertJsonPath('data.status', 'received_by_pastor');
    patchStatus($admin, $p, ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');

    $rows = PaymentStatusHistory::where('payment_id', $p->id)->orderBy('id')->get();
    expect($rows->pluck('to_status')->map->value->all())->toBe(['received_by_pastor', 'approved'])
        ->and($rows->first()->changed_by)->toBe($admin->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'payment.status_changed', 'actor_id' => $admin->id]);
});

it('requires a reason to reject', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent());

    patchStatus($admin, $p, ['status' => 'rejected'])->assertStatus(422)->assertJsonPath('code', 'validation_error');
    patchStatus($admin, $p, ['status' => 'rejected', 'reason' => 'Amount mismatch'])->assertOk()
        ->assertJsonPath('data.rejection_reason', 'Amount mismatch');
});

it('only allows received_by_pastor on the pastor route', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent(), ['route' => PaymentRoute::CountryAdmin, 'pastor_name' => null]);

    patchStatus($admin, $p, ['status' => 'received_by_pastor'])->assertStatus(422)->assertJsonPath('code', 'invalid_status_transition');
    patchStatus($admin, $p, ['status' => 'approved'])->assertOk();
});

it('rejects invalid transitions', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent());

    patchStatus($admin, $p, ['status' => 'submitted'])->assertStatus(422);
    patchStatus($admin, $p, ['status' => 'approved'])->assertOk();
    patchStatus($admin, $p, ['status' => 'received_by_pastor'])->assertStatus(422);
});

it('lets only a super admin correct a decided payment, with a reason', function () {
    $admin = makeAdmin();
    $super = makeAdmin(Role::SuperAdmin);
    $p = makePayment(makeStudent(), ['status' => PaymentStatus::Approved]);

    patchStatus($admin, $p, ['status' => 'rejected', 'reason' => 'oops'])->assertStatus(422)->assertJsonPath('code', 'invalid_status_transition');
    patchStatus($super, $p, ['status' => 'rejected'])->assertStatus(422)->assertJsonPath('code', 'validation_error');
    patchStatus($super, $p, ['status' => 'rejected', 'reason' => 'Duplicate'])->assertOk();
});

it('forbids students from changing status and keeps a failed change out of history', function () {
    $s = makeStudent();
    $p = makePayment($s);

    actingAsStudentToken($s)->patchJson("/api/v1/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertStatus(403);
    expect($p->fresh()->status)->toBe(PaymentStatus::Submitted)->and(PaymentStatusHistory::count())->toBe(0);
});

it('does not allow history rows to be modified or deleted', function () {
    $p = makePayment(makeStudent());
    $h = PaymentStatusHistory::create(['payment_id' => $p->id, 'to_status' => 'submitted']);

    expect(fn () => $h->update(['reason' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $h->delete())->toThrow(LogicException::class);
});

it('shows the admin the internal status and a full payment detail', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent(), ['status' => PaymentStatus::ReceivedByPastor]);

    actingAsAdminToken($admin)->getJson("/api/v1/admin/payments/{$p->uuid}")->assertOk()
        ->assertJsonPath('data.status', 'received_by_pastor')->assertJsonPath('data.student_status', 'pending')
        ->assertJsonPath('data.admin_note', 'SECRET ADMIN NOTE');
});
