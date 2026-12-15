<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Payments waiting for an admin (submitted, or received by the pastor). */
    public const PENDING = [PaymentStatus::Submitted->value, PaymentStatus::ReceivedByPastor->value];

    /** @param  ?Course  $course  limit every figure to one course */
    public static function stats(?Course $course = null): array
    {
        $payments = fn () => Payment::query()
            ->when($course, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('course_id', $course->id)));
        $byStatus = $payments()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        $activeStudents = $course
            ? Enrollment::where('course_id', $course->id)->where('status', EnrollmentStatus::Active->value)->distinct()->count('student_id')
            : Student::whereHas('user', fn ($u) => $u->where('status', 'active'))->count();

        return [
            'students' => [
                'active' => $activeStudents,
                'inactive' => $course ? 0 : Student::whereHas('user', fn ($u) => $u->where('status', 'inactive'))->count(),
            ],
            'active_enrollments' => Enrollment::where('status', EnrollmentStatus::Active->value)
                ->when($course, fn ($q) => $q->where('course_id', $course->id))->count(),
            'payments' => collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all(),
            'approved_this_month' => $payments()->where('status', PaymentStatus::Approved->value)
                ->where('status_changed_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    /**
     * Pending payments grouped by course (one row per course and currency): count and total amount.
     * Payments not linked to a course come back with a null course.
     *
     * @return array<int,array{course_uuid:?string,course:?string,currency:string,count:int,total:string}>
     */
    public static function pendingByCourse(?Course $course = null): array
    {
        return Payment::query()->whereIn('payments.status', self::PENDING)
            ->leftJoin('enrollments', 'enrollments.id', '=', 'payments.enrollment_id')
            ->leftJoin('courses', 'courses.id', '=', 'enrollments.course_id')
            ->when($course, fn ($q) => $q->where('courses.id', $course->id))
            ->selectRaw('courses.uuid as course_uuid, courses.title as course_title, payments.currency as currency, count(*) as c, sum(payments.amount) as total')
            ->groupBy('courses.uuid', 'courses.title', 'payments.currency')
            ->orderByDesc('c')->get()
            ->map(fn ($r) => [
                'course_uuid' => $r->course_uuid, 'course' => $r->course_title, 'currency' => $r->currency,
                'count' => (int) $r->c, 'total' => number_format((float) $r->total, 2, '.', ''),
            ])->all();
    }

    public function __invoke(Request $request)
    {
        $course = $request->filled('course_uuid') ? Course::where('uuid', $request->query('course_uuid'))->firstOrFail() : null;

        return response()->json(['data' => array_merge(self::stats($course), [
            'pending_by_course' => self::pendingByCourse($course),
            'recent_activity' => AuditLog::with('actor:id,name')->latest('id')->limit(15)->get()
                ->map(fn ($l) => ['action' => $l->action, 'actor' => $l->actor?->name, 'at' => $l->created_at?->toIso8601String()]),
        ])]);
    }
}
