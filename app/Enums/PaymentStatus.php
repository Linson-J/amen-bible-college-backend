<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Submitted = 'submitted';
    case ReceivedByPastor = 'received_by_pastor';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** The ONLY status a student may ever see. */
    public function forStudent(): string
    {
        return match ($this) {
            self::Submitted, self::ReceivedByPastor => 'pending',
            self::Approved => 'approved',
            self::Rejected => 'rejected',
        };
    }

    public function studentLabel(): string
    {
        return match ($this->forStudent()) {
            'pending' => 'Pending verification',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        };
    }

    public function isStudentVisibleChange(self $to): bool
    {
        return $this->forStudent() !== $to->forStudent();
    }
}
