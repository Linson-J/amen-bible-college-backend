<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\EnrollmentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function edit(Enrollment $enrollment)
    {
        return view('admin.enrollments.edit', [
            'enrollment' => $enrollment->load(['student.user', 'course']),
            // published courses, plus the current one even if it has since been archived
            'courses' => Course::where(fn ($q) => $q->published()->orWhere('id', $enrollment->course_id))->orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate([
            'course_uuid' => ['required', 'uuid', 'exists:courses,uuid'],
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
            'start_date' => ['required', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // an empty end date means "recalculate from the course duration"
        if (blank($data['expected_end_date'] ?? null)) {
            unset($data['expected_end_date']);
            $changed = $data['course_uuid'] !== $enrollment->course->uuid
                || $data['start_date'] !== $enrollment->start_date->toDateString();
            if (! $changed) {
                $data['expected_end_date'] = $enrollment->expected_end_date->toDateString();
            }
        }
        if (! array_key_exists('agreed_fee', $data) || $data['agreed_fee'] === null) {
            unset($data['agreed_fee']);
        }

        try {
            $this->enrollments->update($enrollment, $request->user(), $data);
        } catch (ApiException $e) {
            return back()->withInput()->withErrors($e->errors ?: ['course_uuid' => $e->getMessage()]);
        }

        return redirect()->route('admin.students.show', $enrollment->student)->with('status', 'Course updated.');
    }
}
