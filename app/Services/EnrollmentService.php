<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentStatusHistory;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function __construct(private AuditService $audit) {}

    /**
     * Admin-only: assign a course to a student.
     * When the agreed fee is above zero, a pending "course fee" payment row is created automatically
     * so the admin can see it in Payments and approve / reject it.
     */
    public function assign(Student $student, Course $course, User $actor, string $startDate, ?string $agreedFee = null, ?string $notes = null): Enrollment
    {
        if (! $actor->isAdmin()) {
            throw new ApiException('forbidden', 'Only an admin can assign courses.', 403);
        }

        $this->guardNoActiveDuplicate($student, $course);

        return DB::transaction(function () use ($student, $course, $actor, $startDate, $agreedFee, $notes) {
            $start = Carbon::parse($startDate)->startOfDay();

            $enrollment = $student->enrollments()->create([
                'course_id' => $course->id,
                'start_date' => $start,
                'expected_end_date' => $course->duration_unit->addTo($start, $course->duration_value),
                'status' => EnrollmentStatus::Active,
                'agreed_fee' => $agreedFee ?? $course->fee_amount,
                'currency' => $course->fee_currency,
                'assigned_by' => $actor->id,
                'notes' => $notes,
            ]);

            $this->createFeePayment($enrollment, $course, $actor);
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
                if (! array_key_exists('agreed_fee', $data)) {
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
            $this->syncFeePayment($enrollment, $actor);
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

    private function createFeePayment(Enrollment $enrollment, Course $course, User $actor): void
    {
        if ((float) $enrollment->agreed_fee <= 0) {
            return;
        }

        $payment = Payment::create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'origin' => 'enrollment',
            'route' => null,
            'method' => null,
            'amount' => $enrollment->agreed_fee,
            'currency' => $enrollment->currency,
            'paid_on' => now()->toDateString(),
            'status' => PaymentStatus::Submitted,
            'admin_note' => 'Course fee for '.$course->title,
        ]);

        PaymentStatusHistory::create([
            'payment_id' => $payment->id, 'from_status' => null, 'to_status' => PaymentStatus::Submitted,
            'reason' => 'Created automatically when the course was assigned', 'changed_by' => $actor->id, 'ip' => request()?->ip(),
        ]);
    }

    /** Keep the still-undecided auto fee row in step with the enrollment's course and agreed fee. */
    private function syncFeePayment(Enrollment $enrollment, User $actor): void
    {
        $fee = Payment::where('enrollment_id', $enrollment->id)->where('origin', 'enrollment')->first();

        if (! $fee) {
            if ($enrollment->status === EnrollmentStatus::Active) {
                $this->createFeePayment($enrollment, $enrollment->course, $actor);
            }

            return;
        }

        if ($fee->status === PaymentStatus::Submitted && (float) $enrollment->agreed_fee > 0) {
            $fee->update([
                'amount' => $enrollment->agreed_fee,
                'currency' => $enrollment->currency,
                'admin_note' => 'Course fee for '.$enrollment->course->title,
            ]);
        }
    }
}
