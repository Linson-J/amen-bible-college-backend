<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    private function present(Announcement $a): array
    {
        return [
            'uuid' => $a->uuid, 'title' => $a->title, 'body' => $a->body, 'audience' => $a->audience,
            'course_uuid' => $a->course?->uuid, 'publish_at' => $a->publish_at?->toIso8601String(), 'is_published' => $a->is_published,
        ];
    }

    private function rules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:255'],
            'body' => [$req, 'string', 'max:10000'],
            'audience' => ['sometimes', Rule::in(['all', 'course'])],
            'course_uuid' => ['nullable', 'uuid', 'exists:courses,uuid', 'required_if:audience,course'],
            'publish_at' => ['nullable', 'date'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    private function fields(array $data): array
    {
        if (array_key_exists('course_uuid', $data)) {
            $data['course_id'] = $data['course_uuid'] ? Course::where('uuid', $data['course_uuid'])->value('id') : null;
            unset($data['course_uuid']);
        }

        return $data;
    }

    public function index()
    {
        return response()->json(['data' => Announcement::with('course')->latest()->limit(100)->get()->map(fn ($a) => $this->present($a))]);
    }

    public function store(Request $request)
    {
        $a = Announcement::create($this->fields($request->validate($this->rules())) + ['created_by' => $request->user()->id]);

        return response()->json(['data' => $this->present($a->load('course'))], 201);
    }

    public function show(Announcement $announcement)
    {
        return response()->json(['data' => $this->present($announcement->load('course'))]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->fields($request->validate($this->rules(true))));

        return response()->json(['data' => $this->present($announcement->load('course'))]);
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
