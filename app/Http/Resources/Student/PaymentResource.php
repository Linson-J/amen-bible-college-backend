<?php

namespace App\Http\Resources\Student;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the STUDENT sees. Never exposes admin_note, status_changed_by, history or the raw status.
 *
 * @mixin \App\Models\Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $decided = in_array($this->status->forStudent(), ['approved', 'rejected'], true);

        return [
            'uuid' => $this->uuid,
            'route' => $this->route->value,
            'pastor_name' => $this->pastor_name,
            'course' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->course ? [
                'uuid' => $this->enrollment->course->uuid,
                'title' => $this->enrollment->course->title,
            ] : null),
            'amount' => number_format((float) $this->amount, 2, '.', ''),
            'currency' => $this->currency,
            'method' => $this->method->value,
            'reference' => $this->reference,
            'upi_id' => $this->upi_id,
            'bank_name' => $this->bank_name,
            'account_holder' => $this->account_holder,
            'account_last4' => $this->account_last4,
            'note' => $this->student_note,
            // fee position of the course this payment belongs to (agreed / paid / balance); null when not linked to a course
            'fee' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->feeSummary()),
            // true when this payment alone does not cover the agreed fee
            'is_partial' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->agreed_fee !== null
                && (float) $this->amount < (float) $this->enrollment->agreed_fee),
            'paid_on' => $this->paid_on->toDateString(),
            'status' => $this->status->forStudent(),
            'status_label' => $this->status->studentLabel(),
            'rejection_reason' => $this->status->forStudent() === 'rejected' ? $this->rejection_reason : null,
            'proofs' => $this->whenLoaded('proofs', fn () => $this->proofs->map(fn ($p) => [
                'uuid' => $p->uuid,
                'mime' => $p->mime,
            ])->values()),
            'submitted_at' => $this->created_at->toIso8601String(),
            'decided_at' => $decided ? $this->status_changed_at?->toIso8601String() : null,
        ];
    }
}
