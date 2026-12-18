<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Exceptions\ApiException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function __construct(private AuditService $audit) {}

    /**
     * Admin-only: assign a course to a student.
     * The student is charged the full course fee: `agreed_fee` defaults to the course's `fee_amount`
     * (an admin may pass a different amount). Nothing is created in Payments; the student's balance is
     * derived from approved payments.
     */
    public function assign(Student $student, Course $course, User $actor, string $startDate, ?string $agreedFee = null, ?string $notes = null): Enrollment
    {
        if (! $actor->isAdmin()) {
            throw new ApiException('forbidden', 'Only an admin can assign courses.', 403);
        }

        $this->guardNoActiveDuplicate($student, $course);

        return DB::transaction(function () use ($student, $course, $actor, $startDate, $agreedFee, $notes) {
            $start = Carbon::parse($startDate)->startOfDay();
            $agreedFee ??= $course->fee_amount !== null ? (string) $course->fee_amount : null;

            $enrollment = $student->enrollments()->create([
                'course_id' => $course->id,
                'start_date' => $start,
                'expected_end_date' => $course->duration_unit->addTo($start, $course->duration_value),
                'status' => EnrollmentStatus::Active,
                'agreed_fee' => $agreedFee,
                'currency' => $course->fee_currency,
                'assigned_by' => $actor->id,
                'notes' => $notes,
            ]);

            $this->audit->log('enrollment.created', $actor, $enrollment, null, [
                'student_id' => $student->id, 'course_id' => $course->id,
            ]);

            return $enrollment;
        });
    }

    /**
     * Admin-only edit: course, dates, fee, status, notes.
     * Changing the course re-derives the end date (unless one is supplied) and the currency.
     *
     * @param  array<string,mixed>  $data  may include course_uuid
     */
    public function update(Enrollment $enrollment, User $actor, array $data): Enrollment
    {
        if (! $actor->isAdmin()) {
            throw new ApiException('forbidden', 'Only an admin can change enrollments.', 403);
        }

        return DB::transaction(function () use ($enrollment, $actor, $data) {
            $old = $enrollment->only(['course_id', 'status', 'start_date', 'expected_end_date', 'agreed_fee']);
            $course = $enrollment->course;

            if (! empty($data['course_uuid']) && $data['course_uuid'] !== $course->uuid) {
                $course = Course::where('uuid', $data['course_uuid'])->firstOrFail();
                $data['course_id'] = $course->id;
                $data['currency'] = $course->fee_currency;
                // a new course carries its own full fee unless the admin typed one
                if (! array_key_exists('agreed_fee', $data) || $data['agreed_fee'] === null) {
                    $data['agreed_fee'] = $course->fee_amount;
                }
            }
            unset($data['course_uuid']);

            $newStatus = $data['status'] ?? $enrollment->status->value;
            $courseId = $data['course_id'] ?? $enrollment->course_id;
            if ($newStatus === EnrollmentStatus::Active->value) {
                $dup = Enrollment::where('student_id', $enrollment->student_id)->where('course_id', $courseId)
                    ->where('status', EnrollmentStatus::Active->value)->whereKeyNot($enrollment->id)->exists();
                if ($dup) {
                    throw new ApiException('validation_error', 'The student already has an active enrollment in this course.', 422, [
                        'course_uuid' => ['The student already has an active enrollment in this course.'],
                    ]);
                }
            }

            // end date follows the (possibly new) start date and course duration unless the admin set one
            if ((isset($data['course_id']) || isset($data['start_date'])) && ! isset($data['expected_end_date'])) {
                $start = Carbon::parse($data['start_date'] ?? $enrollment->start_date)->startOfDay();
                $data['expected_end_date'] = $course->duration_unit->addTo($start, $course->duration_value);
            }

            $enrollment->fill($data)->save();
            $this->audit->log('enrollment.updated', $actor, $enrollment, $old, $enrollment->only(array_keys($old)));

            return $enrollment->refresh();
        });
    }

    private function guardNoActiveDuplicate(Student $student, Course $course): void
    {
        $exists = $student->enrollments()->where('course_id', $course->id)
            ->where('status', EnrollmentStatus::Active->value)->exists();

        if ($exists) {
            throw new ApiException('validation_error', 'The student already has an active enrollment in this course.', 422, [
                'course_uuid' => ['The student already has an active enrollment in this course.'],
            ]);
        }
    }
}
