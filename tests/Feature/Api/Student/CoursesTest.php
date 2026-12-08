<?php

use App\Enums\CourseStatus;
use App\Services\EnrollmentService;

it('lists only published courses with correct is_enrolled', function () {
    $s = makeStudent();
    $mine = makeCourse(['title' => 'Mine']);
    $other = makeCourse(['title' => 'Other']);
    makeCourse(['title' => 'Hidden draft', 'status' => CourseStatus::Draft]);
    makeCourse(['title' => 'Old', 'status' => CourseStatus::Archived]);

    app(EnrollmentService::class)->assign($s, $mine, makeAdmin(), '2027-01-10');

    $res = actingAsStudentToken($s)->getJson('/api/v1/student/courses')->assertOk();
    $titles = collect($res->json('data'));

    expect($titles->pluck('title')->all())->not->toContain('Hidden draft', 'Old')
        ->and($titles->firstWhere('title', 'Mine')['is_enrolled'])->toBeTrue()
        ->and($titles->firstWhere('title', 'Other')['is_enrolled'])->toBeFalse();
});

it('404s for unpublished course detail', function () {
    $s = makeStudent();
    $draft = makeCourse(['status' => CourseStatus::Draft]);

    actingAsStudentToken($s)->getJson("/api/v1/student/courses/{$draft->uuid}")->assertNotFound();
});

it('shows my enrollments', function () {
    $s = makeStudent();
    app(EnrollmentService::class)->assign($s, makeCourse(['title' => 'Diploma']), makeAdmin(), '2027-01-10');

    actingAsStudentToken($s)->getJson('/api/v1/student/enrollments')->assertOk()
        ->assertJsonPath('data.0.course.title', 'Diploma')
        ->assertJsonPath('data.0.expected_end_date', '2027-07-10');
});
