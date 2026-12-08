<?php

use App\Http\Controllers\Api\V1\Student\PaymentController as StudentPaymentController;
use App\Http\Controllers\Web\Admin;
use App\Models\PaymentProof;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Temporary signed proof URLs (5 min) – shared by the web admin and both APIs.
Route::get('proofs/{proof}', fn (PaymentProof $proof) => StudentPaymentController::streamProof($proof))
    ->middleware('signed')->name('proofs.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth', 'active', 'roles:super_admin,admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('password', [Admin\AuthController::class, 'passwordForm'])->name('password.edit');
        Route::put('password', [Admin\AuthController::class, 'passwordUpdate'])->name('password.update');
        Route::get('2fa', [Admin\AuthController::class, 'twoFactorForm'])->name('2fa.show');
        Route::post('2fa', [Admin\AuthController::class, 'twoFactorVerify'])->name('2fa.verify')->middleware('throttle:login');

        Route::middleware(['2fa', 'password.changed'])->group(function () {
            Route::get('/', Admin\DashboardController::class)->name('dashboard');
            Route::get('search', Admin\SearchController::class)->name('search');

            Route::get('students', [Admin\StudentController::class, 'index'])->name('students.index');
            Route::get('students/create', [Admin\StudentController::class, 'create'])->name('students.create');
            Route::post('students', [Admin\StudentController::class, 'store'])->name('students.store');
            Route::get('students/{student}', [Admin\StudentController::class, 'show'])->name('students.show');
            Route::patch('students/{student}/status', [Admin\StudentController::class, 'status'])->name('students.status');
            Route::post('students/{student}/reset-password', [Admin\StudentController::class, 'resetPassword'])->name('students.reset');
            Route::post('students/{student}/enrollments', [Admin\StudentController::class, 'assignCourse'])->name('students.assign');

            Route::get('enrollments/{enrollment}/edit', [Admin\EnrollmentController::class, 'edit'])->name('enrollments.edit');
            Route::put('enrollments/{enrollment}', [Admin\EnrollmentController::class, 'update'])->name('enrollments.update');

            Route::get('courses', [Admin\CourseController::class, 'index'])->name('courses.index');
            Route::get('courses/create', [Admin\CourseController::class, 'create'])->name('courses.create');
            Route::post('courses', [Admin\CourseController::class, 'store'])->name('courses.store');
            Route::get('courses/{course}/edit', [Admin\CourseController::class, 'edit'])->name('courses.edit');
            Route::put('courses/{course}', [Admin\CourseController::class, 'update'])->name('courses.update');

            Route::resource('announcements', Admin\AnnouncementController::class)->except('show');
            // settings: super_admin only
            Route::middleware('roles:super_admin')->group(function () {
                Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
                Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            });

            Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');
            Route::patch('payments/{payment}/status', [Admin\PaymentController::class, 'status'])->name('payments.status');
            Route::get('payments/{payment}/proofs/{proof}', [Admin\PaymentController::class, 'proof'])->name('payments.proof');
        });
    });
});
