<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\Admin\StudentController as ApiStudent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentRequest;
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

    public function index(Request $request)
    {
        return view('admin.students.index', [
            'students' => ApiStudent::query($request)->paginate(20)->withQueryString(),
            'courses' => Course::orderBy('title')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.students.create', [
            'courses' => Course::orderBy('title')->get(),
        ]);
    }

    public function store(StoreStudentRequest $request)
    {
        [$student, $temp] = $this->students->create($request->validated(), $request->user());

        // the temporary password is flashed once and shown once
        return redirect()->route('admin.students.show', $student)->with('temporary_password', $temp);
    }

    public function show(Student $student)
    {
        $student->load(['user', 'enrollments.course']);
        $payments = $student->payments()->with(['enrollment.course'])->latest()->get();

        return view('admin.students.show', [
            'student' => $student,
            'payments' => $payments,
            'approvedTotal' => $payments->where('status', PaymentStatus::Approved)->sum('amount'),
            'pendingTotal' => $payments->whereIn('status', [PaymentStatus::Submitted, PaymentStatus::ReceivedByPastor])->sum('amount'),
            'courses' => Course::published()->orderBy('title')->get(),
            'activity' => AuditLog::where('subject_type', 'Student')->where('subject_id', $student->id)->latest('id')->limit(30)->get(),
        ]);
    }

    public function status(Request $request, Student $student)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(UserStatus::class)]]);
        $this->students->setStatus($student, UserStatus::from($data['status']), $request->user());

        return back()->with('status', 'Status updated.');
    }

    public function resetPassword(Request $request, Student $student)
    {
        return back()->with('temporary_password', $this->students->resetPassword($student, $request->user()));
    }

    public function assignCourse(Request $request, Student $student)
    {
        $data = $request->validate([
            'course_uuid' => ['required', 'uuid', 'exists:courses,uuid'],
            'start_date' => ['required', 'date'],
            'agreed_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->enrollments->assign(
                $student, Course::where('uuid', $data['course_uuid'])->firstOrFail(), $request->user(),
                $data['start_date'], $data['agreed_fee'] ?? null,
            );
        } catch (ApiException $e) {
            return back()->withErrors(['course_uuid' => $e->getMessage()]);
        }

        return back()->with('status', 'Course assigned.');
    }
}
