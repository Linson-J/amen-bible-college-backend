<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\Student\PaymentResource;
use Illuminate\Http\Request;

/** The student's fee position per course: agreed fee, paid, balance and the payment history. */
class FeeController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user()->student;
        $enrollments = $student->enrollments()->with('course')->latest('start_date')->get();
        $payments = $student->submittedPayments()->with('proofs')->latest()->get()->groupBy('enrollment_id');

        return response()->json(['data' => $enrollments->map(fn ($e) => [
            'enrollment_uuid' => $e->uuid,
            'course' => ['uuid' => $e->course->uuid, 'title' => $e->course->title],
            'status' => $e->status->value,
            'fee' => $e->feeSummary(),
            'payments' => PaymentResource::collection(
                ($payments[$e->id] ?? collect())->each(fn ($p) => $p->setRelation('enrollment', $e))
            )->resolve(),
        ])->values()]);
    }
}
