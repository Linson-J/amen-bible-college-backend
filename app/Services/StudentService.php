<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentService
{
    public function __construct(private AuditService $audit, private EnrollmentService $enrollments) {}

    /**
     * Admin creates a student account. Returns the student and the initial password (date of birth as DDMMYYYY).
     *
     * @return array{0: Student, 1: string}
     */
    public function create(array $data, User $actor): array
    {
        if (! $actor->isAdmin()) {
            throw new ApiException('forbidden', 'Only an admin can create students.', 403);
        }

        $tempPassword = $this->passwordFromBirthDate($data['date_of_birth'] ?? null);

        $student = DB::transaction(function () use ($data, $actor, $tempPassword) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $tempPassword,
                'status' => UserStatus::Active,
                'must_change_password' => true,
                'created_by' => $actor->id,
            ]);
            $user->assignRole(Role::Student->value);

            $student = Student::create([
                'user_id' => $user->id,
                'student_code' => $this->nextCode(),
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'church_name' => $data['church_name'] ?? null,
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);

            if (! empty($data['course_uuid'])) {
                $course = Course::where('uuid', $data['course_uuid'])->firstOrFail();
                $this->enrollments->assign($student, $course, $actor, $data['start_date'] ?? now()->toDateString(), isset($data['agreed_fee']) ? (string) $data['agreed_fee'] : null);
            }

            // never log the temporary password
            $this->audit->log('student.created', $actor, $student, null, ['student_code' => $student->student_code]);

            return $student;
        });

        return [$student->load('user'), $tempPassword];
    }

    public function update(Student $student, array $data, User $actor): Student
    {
        DB::transaction(function () use ($student, $data, $actor) {
            $student->user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone'])))->save();

            $profile = array_intersect_key($data, array_flip([
                'date_of_birth', 'gender', 'address', 'city', 'country', 'church_name', 'admin_notes',
            ]));
            $student->fill($profile)->save();

            $this->audit->log('student.updated', $actor, $student, null, array_keys($data));
        });

        return $student->refresh();
    }

    public function setStatus(Student $student, UserStatus $status, User $actor): Student
    {
        $student->user->update(['status' => $status]);
        if ($status === UserStatus::Inactive) {
            $student->user->tokens()->delete();
        }
        $this->audit->log('student.status_changed', $actor, $student, null, ['status' => $status->value]);

        return $student;
    }

    /** @return string the new temporary password (shown once) */
    public function resetPassword(Student $student, User $actor): string
    {
        $temp = $this->passwordFromBirthDate($student->date_of_birth);
        $student->user->forceFill(['password' => $temp, 'must_change_password' => true])->save();
        $student->user->tokens()->delete();
        $this->audit->log('student.password_reset', $actor, $student);

        return $temp;
    }

    /** Initial password = date of birth as DDMMYYYY (e.g. 9 Jan 2000 -> 09012000). Random only if no date is on file. */
    private function passwordFromBirthDate(DateTimeInterface|string|null $dob): string
    {
        if (blank($dob)) {
            return Str::password(12);
        }

        return Carbon::parse($dob)->format('dmY');
    }

    private function nextCode(): string
    {
        $prefix = 'ABC-'.now()->year.'-';
        $last = Student::withTrashed()->where('student_code', 'like', $prefix.'%')->orderByDesc('student_code')->value('student_code');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
