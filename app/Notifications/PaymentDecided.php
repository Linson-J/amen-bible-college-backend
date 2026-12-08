<?php

namespace App\Notifications;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Sent to the student ONLY when the student-visible status changes
 * (approved / rejected). Never for received_by_pastor.
 */
class PaymentDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $paymentId, public string $paymentUuid, public string $status, public ?string $reason = null)
    {
        $this->afterCommit();
    }

    public static function for(Payment $payment): self
    {
        return new self($payment->id, $payment->uuid, $payment->status->forStudent(), $payment->rejection_reason);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->status === PaymentStatus::Approved->forStudent();

        return [
            'type' => $approved ? 'payment_approved' : 'payment_rejected',
            'title' => $approved ? 'Payment approved' : 'Payment rejected',
            'body' => $approved
                ? 'Your payment has been approved.'
                : 'Your payment was rejected'.($this->reason ? ': '.$this->reason : '.'),
            'payment_uuid' => $this->paymentUuid,
        ];
    }
}
