<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Api\V1\Admin\DashboardController as ApiDashboard;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Payment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $course = $request->filled('course') ? Course::where('uuid', $request->query('course'))->first() : null;

        return view('admin.dashboard', [
            'courses' => Course::orderBy('title')->get(['id', 'uuid', 'title']),
            'course' => $course,
            'stats' => ApiDashboard::stats($course),
            'pendingByCourse' => collect(ApiDashboard::pendingByCourse($course))->groupBy('course_uuid'),
            'needsAction' => Payment::with(['student.user', 'enrollment.course'])
                ->whereIn('status', ApiDashboard::PENDING)
                ->when($course, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('course_id', $course->id)))
                ->latest()->limit(10)->get(),
        ]);
    }
}
