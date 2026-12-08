<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Resources\Admin\PaymentResource;
use App\Http\Resources\Admin\StudentResource;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function __construct(private StudentService $students, private EnrollmentService $enrollments) {}

    public static function query(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        return Student::query()->with(['user', 'enrollments.course'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where('student_code', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            }))
            ->when($request->query('status'), fn ($query, $s) => $query->whereHas('user', fn ($u) => $u->where('status', $s)))
            ->when($request->query('course_uuid'), fn ($query, $c) => $query->whereHas('enrollments.course', fn ($x) => $x->where('uuid', $c)))
            ->when($request->boolean('has_pending_payment'), fn ($query) => $query->whereHas('payments', fn ($p) => $p->whereIn('status', [PaymentStatus::Submitted->value, PaymentStatus::ReceivedByPastor->value])))
            ->latest();
    }

    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        return StudentResource::collection(self::query($request)->paginate($perPage));
    }

    public function store(StoreStudentRequest $request)
    {
        [$student, $temp] = $this->students->create($request->validated(), $request->user());

        return response()->json([
            'data' => (new StudentResource($student->load(['user', 'enrollments.course'])))->resolve(),
            'temporary_password' => $temp, // returned ONCE
        ], 201);
    }

    public function show(Student $student)
    {
        $student->load(['user', 'enrollments.course']);
        $payments = $student->payments()->with(['enrollment.course', 'proofs'])->latest()->get();
        $sum = fn ($statuses) => number_format((float) $payments->whereIn('status', $statuses)->sum('amount'), 2, '.', '');

        return response()->json(['data' => array_merge((new StudentResource($student))->resolve(), [
            'payments' => PaymentResource::collection($payments)->resolve(),
            'totals' => [
                'approved' => $sum([PaymentStatus::Approved]),
                'pending' => $sum([PaymentStatus::Submitted, PaymentStatus::ReceivedByPastor]),
            ],
            'audit_trail' => AuditLog::where('subject_type', 'Student')->where('subject_id', $student->id)
                ->latest('id')->limit(50)->get(['action', 'new_values', 'created_at']),
        ])]);
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($student->user_id)],
            'phone' => ['sometimes', 'nullable', 'regex:/^\+[1-9]\d{6,14}$/', Rule::unique('users', 'phone')->ignore($student->user_id)],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'church_name' => ['sometimes', 'nullable', 'string', 'max:190'],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $student = $this->students->update($student, $data, $request->user());

        return new StudentResource($student->load(['user', 'enrollments.course']));
    }

    public function status(Request $request, Student $student)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)]]);
        $this->students->setStatus($student, UserStatus::from($data['status']), $request->user());

        return new StudentResource($student->refresh()->load('user'));
    }

    public function resetPassword(Request $request, Student $student)
    {
        return response()->json(['temporary_password' => $this->students->resetPassword($student, $request->user())]);
    }

    public function assignCourse(Request $request, Student $student)
    {
        $data = $request->validate([
            'course_uuid' => ['required', 'uuid', 'exists:courses,uuid'],
            'start_date' => ['required', 'date'],
            'agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $course = Course::where('uuid', $data['course_uuid'])->firstOrFail();
        $e = $this->enrollments->assign($student, $course, $request->user(), $data['start_date'], $data['agreed_fee'] ?? null, $data['notes'] ?? null);

        return response()->json(['data' => [
            'uuid' => $e->uuid, 'start_date' => $e->start_date->toDateString(),
            'expected_end_date' => $e->expected_end_date->toDateString(), 'status' => $e->status->value,
            'agreed_fee' => $e->agreed_fee !== null ? number_format((float) $e->agreed_fee, 2, '.', '') : null,
        ]], 201);
    }
}
