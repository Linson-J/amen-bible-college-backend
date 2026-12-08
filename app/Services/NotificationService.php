<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Payment;
use App\Notifications\PaymentDecided;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class NotificationService
{
    /** In-app notification + push for a student-visible payment decision. */
    public function paymentDecided(Payment $payment): void
    {
        $user = $payment->student->user;
        $notification = PaymentDecided::for($payment);

        $user->notify($notification);
        $this->push($user->id, 'student', $notification->toArray($user)['title'], $notification->toArray($user)['body'], [
            'payment_uuid' => $payment->uuid,
        ]);
    }

    /** FCM push; silently skipped when Firebase is not configured. */
    public function push(int $userId, string $app, string $title, string $body, array $data = []): void
    {
        if (! config('firebase.projects.app.credentials')) {
            return;
        }

        $tokens = Device::query()->where('user_id', $userId)->where('app', $app)->pluck('fcm_token')->all();
        if ($tokens === []) {
            return;
        }

        try {
            $message = CloudMessage::new()
                ->withNotification(FcmNotification::create($title, $body))
                ->withData($data);
            app(Messaging::class)->sendMulticast($message, $tokens);
        } catch (\Throwable $e) {
            Log::warning('FCM push failed: '.$e->getMessage());
        }
    }
}
