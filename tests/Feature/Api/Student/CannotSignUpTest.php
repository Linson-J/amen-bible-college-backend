<?php

it('has no registration route', function () {
    foreach (['/api/v1/student/auth/register', '/api/v1/student/register', '/register', '/admin/register'] as $url) {
        $this->postJson($url, ['name' => 'x'])->assertStatus(404);
    }
});

it('does not let a student enroll themselves', function () {
    $s = makeStudent();
    $course = makeCourse();

    actingAsStudentToken($s)->postJson('/api/v1/student/enrollments', ['course_uuid' => $course->uuid])->assertStatus(405);
    expect($s->enrollments()->count())->toBe(0);
});
