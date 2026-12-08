<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Api\V1\Admin\CourseController as ApiCourse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    public function index()
    {
        return view('admin.courses.index', ['courses' => Course::orderBy('sort_order')->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('admin.courses.form', ['course' => new Course(['duration_unit' => 'months', 'fee_currency' => 'CHF', 'status' => 'draft'])]);
    }

    public function store(Request $request)
    {
        $this->save(new Course, $request);

        return redirect()->route('admin.courses.index')->with('status', 'Course created.');
    }

    public function edit(Course $course)
    {
        return view('admin.courses.form', ['course' => $course->load('modules')]);
    }

    public function update(Request $request, Course $course)
    {
        $this->save($course, $request);

        return redirect()->route('admin.courses.index')->with('status', 'Course updated.');
    }

    private function save(Course $course, Request $request): void
    {
        $rules = ApiCourse::rules();
        unset($rules['modules'], $rules['modules.*.title'], $rules['modules.*.description']);
        $data = $request->validate($rules + ['modules_text' => ['nullable', 'string']]);

        DB::transaction(function () use ($course, $data, $request) {
            $modules = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['modules_text'] ?? '')))));
            unset($data['modules_text']);

            $course->fill(array_filter($data, fn ($v) => $v !== null))->save();
            $course->modules()->delete();
            foreach ($modules as $i => $title) {
                $course->modules()->create(['title' => mb_substr($title, 0, 255), 'sort_order' => $i]);
            }
            app(AuditService::class)->log($course->wasRecentlyCreated ? 'course.created' : 'course.updated', $request->user(), $course);
        });
    }
}
