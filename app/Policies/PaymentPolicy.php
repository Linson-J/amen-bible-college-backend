<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /** Students see only their own payments; admins see all. */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->student && $payment->student_id === $user->student->id;
    }

    public function changeStatus(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
