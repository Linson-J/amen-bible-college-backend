<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CourseStatus;
use App\Enums\DurationUnit;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\CourseResource;
use App\Models\Course;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public static function rules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:150'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_value' => [$req, 'integer', 'min:1', 'max:65535'],
            'duration_unit' => [$req, Rule::enum(DurationUnit::class)],
            'fee_amount' => ['nullable', 'numeric', 'min:0'],
            'fee_currency' => ['nullable', 'string', 'size:3'],
            'eligibility' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(CourseStatus::class)],
            'sort_order' => ['nullable', 'integer'],
            'modules' => ['nullable', 'array'],
            'modules.*.title' => ['required', 'string', 'max:255'],
            'modules.*.description' => ['nullable', 'string'],
        ];
    }

    public function index(Request $request)
    {
        return CourseResource::collection(Course::orderBy('sort_order')->orderBy('title')->paginate(min(max((int) $request->query('per_page', 20), 1), 50)));
    }

    public function store(Request $request)
    {
        $course = $this->save(new Course, $request->validate(self::rules()), $request);

        return (new CourseResource($course->load('modules')))->response()->setStatusCode(201);
    }

    public function show(Course $course)
    {
        return new CourseResource($course->load('modules'));
    }

    public function update(Request $request, Course $course)
    {
        return new CourseResource($this->save($course, $request->validate(self::rules(true)), $request)->load('modules'));
    }

    public function status(Request $request, Course $course)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(CourseStatus::class)]]);
        $course->update($data);
        $this->audit->log('course.status_changed', $request->user(), $course, null, $data);

        return new CourseResource($course);
    }

    public function destroy(Request $request, Course $course)
    {
        if ($course->enrollments()->exists()) {
            throw new ApiException('validation_error', 'Course has enrollments; archive it instead.', 422);
        }
        $this->audit->log('course.deleted', $request->user(), $course);
        $course->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function save(Course $course, array $data, Request $request): Course
    {
        return DB::transaction(function () use ($course, $data, $request) {
            $modules = $data['modules'] ?? null;
            unset($data['modules']);
            $course->fill(array_filter($data, fn ($v) => $v !== null))->save();

            if ($modules !== null) {
                $course->modules()->delete();
                foreach (array_values($modules) as $i => $m) {
                    $course->modules()->create(['title' => $m['title'], 'description' => $m['description'] ?? null, 'sort_order' => $i]);
                }
            }
            $this->audit->log($course->wasRecentlyCreated ? 'course.created' : 'course.updated', $request->user(), $course);

            return $course;
        });
    }
}
