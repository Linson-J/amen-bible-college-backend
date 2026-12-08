<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Course */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'duration_value' => $this->duration_value,
            'duration_unit' => $this->duration_unit->value,
            'duration_label' => $this->durationLabel(),
            'fee_amount' => $this->fee_amount !== null ? number_format((float) $this->fee_amount, 2, '.', '') : null,
            'fee_currency' => $this->fee_currency,
            'eligibility' => $this->eligibility,
            'status' => $this->status->value,
            'sort_order' => $this->sort_order,
            'modules' => $this->whenLoaded('modules', fn () => $this->modules->map(fn ($m) => [
                'title' => $m->title, 'description' => $m->description, 'sort_order' => $m->sort_order,
            ])->values()),
        ];
    }
}
