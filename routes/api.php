<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\Student;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {

    // ---------- STUDENT ----------
    Route::prefix('student')->group(function () {
        Route::post('auth/login', [Student\AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'abilities:student', 'active', 'roles:student'])->group(function () {
            Route::post('auth/logout', [Student\AuthController::class, 'logout']);
            Route::put('auth/password', [Student\AuthController::class, 'changePassword']);

            Route::middleware('password.changed')->group(function () {
                Route::get('me', [Student\ProfileController::class, 'show']);
                Route::get('courses', [Student\CourseController::class, 'index']);
                Route::get('courses/{course}', [Student\CourseController::class, 'show']);
                Route::get('enrollments', [Student\EnrollmentController::class, 'index']);
                Route::get('fees', [Student\FeeController::class, 'index']);
                Route::get('contact', Student\ContactController::class);
                Route::get('payments', [Student\PaymentController::class, 'index']);
                Route::post('payments', [Student\PaymentController::class, 'store'])->middleware('throttle:payments');
                Route::get('payments/{payment}', [Student\PaymentController::class, 'show']);
                Route::get('payments/{payment}/proofs/{proof}', [Student\PaymentController::class, 'proof']);
                Route::get('announcements', [Student\AnnouncementController::class, 'index']);
                Route::get('notifications', [Student\NotificationController::class, 'index']);
                Route::post('notifications/read-all', [Student\NotificationController::class, 'readAll']);
                Route::post('devices', [Student\DeviceController::class, 'store']);
                Route::delete('devices/{token}', [Student\DeviceController::class, 'destroy']);
            });
        });
    });

    // ---------- ADMIN ----------
    Route::prefix('admin')->group(function () {
        Route::post('auth/login', [Admin\AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'abilities:admin', 'active', 'roles:super_admin,admin'])->group(function () {
            Route::post('auth/logout', [Admin\AuthController::class, 'logout']);
            Route::get('me', [Admin\AuthController::class, 'me']);
            Route::put('auth/password', [Admin\AuthController::class, 'changePassword']);

            Route::middleware('password.changed')->group(function () {
                Route::get('dashboard', Admin\DashboardController::class);
                Route::get('search', Admin\SearchController::class);

                Route::get('students', [Admin\StudentController::class, 'index']);
                Route::post('students', [Admin\StudentController::class, 'store']);
                Route::get('students/{student}', [Admin\StudentController::class, 'show']);
                Route::put('students/{student}', [Admin\StudentController::class, 'update']);
                Route::patch('students/{student}/status', [Admin\StudentController::class, 'status']);
                Route::post('students/{student}/reset-password', [Admin\StudentController::class, 'resetPassword']);
                Route::post('students/{student}/enrollments', [Admin\StudentController::class, 'assignCourse']);
                Route::patch('enrollments/{enrollment}', [Admin\EnrollmentController::class, 'update']);

                Route::get('courses', [Admin\CourseController::class, 'index']);
                Route::post('courses', [Admin\CourseController::class, 'store']);
                Route::get('courses/{course}', [Admin\CourseController::class, 'show']);
                Route::put('courses/{course}', [Admin\CourseController::class, 'update']);
                Route::patch('courses/{course}/status', [Admin\CourseController::class, 'status']);
                Route::delete('courses/{course}', [Admin\CourseController::class, 'destroy']);

                Route::get('payments', [Admin\PaymentController::class, 'index']);
                Route::get('payments/{payment}', [Admin\PaymentController::class, 'show']);
                Route::patch('payments/{payment}/status', [Admin\PaymentController::class, 'status']);
                Route::get('payments/{payment}/proofs/{proof}', [Admin\PaymentController::class, 'proof']);

                Route::apiResource('announcements', Admin\AnnouncementController::class);

                Route::get('settings/contact', [Admin\SettingController::class, 'show']);
                Route::put('settings/contact', [Admin\SettingController::class, 'update']);
            });
        });
    });
});
