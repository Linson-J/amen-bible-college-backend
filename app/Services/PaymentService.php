<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRoute;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Models\Payment;
use App\Models\PaymentStatusHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
        private ProofStorageService $proofs,
    ) {}

    /**
     * Student records a payment. Idempotent per $idempotencyKey.
     *
     * @param  array<string,mixed>  $data  validated fields (enrollment already resolved to its id)
     * @param  UploadedFile[]  $files
     */
    public function create(Student $student, array $data, array $files = [], ?string $idempotencyKey = null): Payment
    {
        if ($idempotencyKey) {
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                if ($existing->student_id !== $student->id) {
                    throw new ApiException('duplicate_request', 'Duplicate request.', 409);
                }

                return $existing;
            }
        }

        return DB::transaction(function () use ($student, $data, $files, $idempotencyKey) {
            $route = PaymentRoute::from($data['route']);
            $payment = Payment::create([
                'student_id' => $student->id,
                'enrollment_id' => $data['enrollment_id'] ?? null,
                'route' => $route,
                'pastor_name' => $route === PaymentRoute::Pastor ? trim((string) ($data['pastor_name'] ?? '')) : null,
                'amount' => $data['amount'],
                'currency' => strtoupper($data['currency']),
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'upi_id' => $data['method'] === PaymentMethod::Upi->value ? ($data['upi_id'] ?? null) : null,
                'bank_name' => $data['method'] === PaymentMethod::BankTransfer->value ? ($data['bank_name'] ?? null) : null,
                'account_holder' => $data['method'] === PaymentMethod::BankTransfer->value ? ($data['account_holder'] ?? null) : null,
                'account_last4' => $data['method'] === PaymentMethod::BankTransfer->value ? ($data['account_last4'] ?? null) : null,
                'paid_on' => $data['paid_on'],
                'student_note' => $data['note'] ?? null,
                'status' => PaymentStatus::Submitted,
                'resubmission_of_id' => $data['resubmission_of_id'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach (array_slice($files, 0, 3) as $file) {
                $this->proofs->store($payment, $file);
            }

            PaymentStatusHistory::create([
                'payment_id' => $payment->id,
                'from_status' => null,
                'to_status' => PaymentStatus::Submitted,
                'changed_by' => $student->user_id,
                'ip' => request()?->ip(),
            ]);
            $this->audit->log('payment.created', $student->user, $payment, null, ['amount' => (string) $payment->amount]);

            return $payment;
        });
    }

    public function proofRequired(string|PaymentMethod $method): bool
    {
        $method = $method instanceof PaymentMethod ? $method : PaymentMethod::from($method);

        return $method !== PaymentMethod::Cash;
    }

    /** Whether $actor may move $payment to $to (policy + service defence in depth). */
    public function canTransition(Payment $payment, PaymentStatus $to, User $actor): bool
    {
        if (! $actor->isAdmin()) {
            return false;
        }

        $from = $payment->status;

        return match (true) {
            $from === PaymentStatus::Submitted && $to === PaymentStatus::ReceivedByPastor => $payment->route === PaymentRoute::Pastor,
            $from === PaymentStatus::Submitted && in_array($to, [PaymentStatus::Approved, PaymentStatus::Rejected], true) => true,
            $from === PaymentStatus::ReceivedByPastor && in_array($to, [PaymentStatus::Approved, PaymentStatus::Rejected], true) => true,
            // corrections
            $from === PaymentStatus::Approved && $to === PaymentStatus::Rejected,
            $from === PaymentStatus::Rejected && $to === PaymentStatus::Approved => $actor->isSuperAdmin(),
            default => false,
        };
    }

    public function changeStatus(Payment $payment, PaymentStatus $to, User $actor, ?string $reason = null, ?string $adminNote = null): Payment
    {
        $notify = false;

        $payment = DB::transaction(function () use ($payment, $to, $actor, $reason, $adminNote, &$notify) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $this->canTransition($locked, $to, $actor)) {
                throw new ApiException(
                    'invalid_status_transition',
                    "Cannot change payment from {$from->value} to {$to->value}.",
                    422,
                );
            }

            $isCorrection = in_array($from, [PaymentStatus::Approved, PaymentStatus::Rejected], true);
            if (($to === PaymentStatus::Rejected || $isCorrection) && blank($reason)) {
                throw new ApiException('validation_error', 'A reason is required.', 422, ['reason' => ['A reason is required.']]);
            }

            $locked->forceFill([
                'status' => $to,
                'rejection_reason' => $to === PaymentStatus::Rejected ? $reason : null,
                'admin_note' => $adminNote ?? $locked->admin_note,
                'status_changed_by' => $actor->id,
                'status_changed_at' => now(),
            ])->save();

            PaymentStatusHistory::create([
                'payment_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'changed_by' => $actor->id,
                'ip' => request()?->ip(),
            ]);

            $this->audit->log('payment.status_changed', $actor, $locked, ['status' => $from->value], ['status' => $to->value]);

            // auto-created course-fee rows are admin bookkeeping: the student never submitted them, so never notify
            $notify = ! $locked->isCourseFee() && $from->isStudentVisibleChange($to);

            return $locked;
        });

        // After commit: notify the student only for student-visible changes.
        if ($notify) {
            $this->notifications->paymentDecided($payment->loadMissing('student.user'));
        }

        return $payment;
    }
}
