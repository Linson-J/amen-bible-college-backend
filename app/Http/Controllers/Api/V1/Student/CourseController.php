<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Student\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    private function enrolledIds(Request $request): array
    {
        return $request->user()->student->enrollments()
            ->where('status', EnrollmentStatus::Active->value)
            ->pluck('course_id')->all();
    }

    public function index(Request $request)
    {
        $ids = $this->enrolledIds($request);
        $courses = Course::published()->orderBy('sort_order')->orderBy('title')->get();

        return response()->json(['data' => $courses->map(fn ($c) => (new CourseResource($c, $ids))->resolve())]);
    }

    public function show(Request $request, string $course)
    {
        $model = Course::published()->where('uuid', $course)->with('modules')->firstOrFail();

        return response()->json(['data' => (new CourseResource($model, $this->enrolledIds($request)))->resolve()]);
    }
}
