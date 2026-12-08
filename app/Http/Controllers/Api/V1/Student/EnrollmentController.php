<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $enrollments = $request->user()->student->enrollments()->with('course')->latest('start_date')->get();

        // agreed_fee/notes are admin-side details and are not exposed here
        return response()->json(['data' => $enrollments->map(fn ($e) => [
            'uuid' => $e->uuid,
            'course' => ['uuid' => $e->course->uuid, 'title' => $e->course->title, 'duration_label' => $e->course->durationLabel()],
            'start_date' => $e->start_date->toDateString(),
            'expected_end_date' => $e->expected_end_date->toDateString(),
            'status' => $e->status->value,
        ])]);
    }
}
