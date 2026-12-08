<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'student_code' => $this->student_code,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'phone' => $this->user->phone,
            'status' => $this->user->status->value,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'church_name' => $this->church_name,
            'admin_notes' => $this->admin_notes,
            'last_login_at' => $this->user->last_login_at?->toIso8601String(),
            'enrollments' => $this->whenLoaded('enrollments', fn () => $this->enrollments->map(fn ($e) => [
                'uuid' => $e->uuid,
                'course' => ['uuid' => $e->course->uuid, 'title' => $e->course->title],
                'start_date' => $e->start_date->toDateString(),
                'expected_end_date' => $e->expected_end_date->toDateString(),
                'status' => $e->status->value,
                'agreed_fee' => $e->agreed_fee !== null ? number_format((float) $e->agreed_fee, 2, '.', '') : null,
                'currency' => $e->currency,
            ])->values()),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
