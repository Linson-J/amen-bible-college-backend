<?php

use App\Enums\CourseStatus;
use App\Enums\DurationUnit;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRoute;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentRecipient;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        $this->seed(DatabaseSeeder::class); // roles, permissions, seed courses
    })
    ->in('Feature');

/* ---------- test helpers ---------- */

function makeAdmin(Role $role = Role::Admin, array $attrs = []): User
{
    static $n = 0;
    $n++;
    $u = User::create($attrs + [
        'name' => "Admin $n", 'email' => "admin$n@test.org", 'password' => 'Passw0rd!x',
        'status' => UserStatus::Active, 'must_change_password' => false,
    ]);
    $u->assignRole($role->value);

    return $u;
}

function makeStudent(array $attrs = []): Student
{
    static $n = 0;
    $n++;
    $u = User::create($attrs + [
        'name' => "Student $n", 'email' => "student$n@test.org", 'phone' => '+4179000'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
        'password' => 'Passw0rd!x', 'status' => UserStatus::Active, 'must_change_password' => false,
    ]);
    $u->assignRole(Role::Student->value);

    return Student::create(['user_id' => $u->id, 'student_code' => 'ABC-2026-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT)]);
}


function makeCourse(array $attrs = []): Course
{
    return Course::create($attrs + [
        'title' => 'Course '.uniqid(), 'duration_value' => 6, 'duration_unit' => DurationUnit::Months,
        'fee_amount' => 500, 'fee_currency' => 'CHF', 'status' => CourseStatus::Published,
    ]);
}

function makePayment(Student $student, array $attrs = []): Payment
{

    return Payment::create($attrs + [
        'student_id' => $student->id, 'route' => PaymentRoute::Pastor, 'pastor_name' => 'Pastor John',
        'amount' => '120.00', 'currency' => 'CHF', 'method' => PaymentMethod::Cash, 'paid_on' => now()->toDateString(),
        'status' => PaymentStatus::Submitted, 'admin_note' => 'SECRET ADMIN NOTE',
    ]);
}

function actingAsStudentToken(Student $student)
{
    app('auth')->forgetGuards(); // the Sanctum guard caches its user between requests in one test

    return test()->withToken($student->user->createToken('t', ['student'], now()->addDay())->plainTextToken);
}

function actingAsAdminToken(User $admin)
{
    app('auth')->forgetGuards();

    return test()->withToken($admin->createToken('t', ['admin'], now()->addDay())->plainTextToken);
}
