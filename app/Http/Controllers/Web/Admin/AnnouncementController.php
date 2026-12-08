<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('admin.announcements.index', ['announcements' => Announcement::with('course')->latest()->paginate(20)]);
    }

    public function create()
    {
        return view('admin.announcements.form', [
            'announcement' => new Announcement(['audience' => 'all', 'is_published' => true]),
            'courses' => Course::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Announcement::create($this->data($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement saved.');
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.form', ['announcement' => $announcement->load('course'), 'courses' => Course::orderBy('title')->get()]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->data($request));

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement deleted.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(['all', 'course'])],
            'course_uuid' => ['nullable', 'uuid', 'exists:courses,uuid', 'required_if:audience,course'],
            'publish_at' => ['nullable', 'date'],
        ]);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'course_id' => $data['audience'] === 'course' ? Course::where('uuid', $data['course_uuid'])->value('id') : null,
            'publish_at' => $data['publish_at'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
