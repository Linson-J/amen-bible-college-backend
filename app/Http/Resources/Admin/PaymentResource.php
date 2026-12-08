<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status->value,            // internal status
            'student_status' => $this->status->forStudent(),
            'origin' => $this->origin,                    // student | enrollment (auto course fee)
            'route' => $this->route?->value,
            'student' => $this->whenLoaded('student', fn () => [
                'uuid' => $this->student->uuid,
                'student_code' => $this->student->student_code,
                'name' => $this->student->user->name,
            ]),
            'pastor_name' => $this->pastor_name,
            'course' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->course ? [
                'uuid' => $this->enrollment->course->uuid, 'title' => $this->enrollment->course->title,
                'agreed_fee' => $this->enrollment->agreed_fee !== null ? number_format((float) $this->enrollment->agreed_fee, 2, '.', '') : null,
            ] : null),
            'amount' => number_format((float) $this->amount, 2, '.', ''),
            'currency' => $this->currency,
            'method' => $this->method?->value,
            'reference' => $this->reference,
            'paid_on' => $this->paid_on->toDateString(),
            'student_note' => $this->student_note,
            'rejection_reason' => $this->rejection_reason,
            'admin_note' => $this->admin_note,
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'proofs' => $this->whenLoaded('proofs', fn () => $this->proofs->map(fn ($p) => [
                'uuid' => $p->uuid, 'mime' => $p->mime, 'size_bytes' => $p->size_bytes,
            ])->values()),
            'history' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($h) => [
                'from' => $h->from_status?->value, 'to' => $h->to_status->value, 'reason' => $h->reason,
                'changed_by' => $h->changedBy?->name, 'at' => $h->created_at?->toIso8601String(),
            ])->values()),
            'submitted_at' => $this->created_at->toIso8601String(),
        ];
    }
}
