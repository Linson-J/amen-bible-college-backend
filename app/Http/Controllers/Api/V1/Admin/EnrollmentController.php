<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function update(Request $request, Enrollment $enrollment, EnrollmentService $service)
    {
        $data = $request->validate([
            'course_uuid' => ['sometimes', 'uuid', 'exists:courses,uuid'],
            'status' => ['sometimes', Rule::enum(EnrollmentStatus::class)],
            'start_date' => ['sometimes', 'date'],
            'expected_end_date' => ['sometimes', 'date'],
            'agreed_fee' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $e = $service->update($enrollment, $request->user(), $data);

        return response()->json(['data' => [
            'uuid' => $e->uuid, 'course_uuid' => $e->course->uuid, 'status' => $e->status->value,
            'start_date' => $e->start_date->toDateString(), 'expected_end_date' => $e->expected_end_date->toDateString(),
            'agreed_fee' => $e->agreed_fee !== null ? number_format((float) $e->agreed_fee, 2, '.', '') : null,
        ]]);
    }
}
