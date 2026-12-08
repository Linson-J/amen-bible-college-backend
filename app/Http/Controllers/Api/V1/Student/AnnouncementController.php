<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $courseIds = $request->user()->student->enrollments()
            ->where('status', EnrollmentStatus::Active->value)->pluck('course_id');

        $items = Announcement::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn ($q) => $q->where('audience', 'all')->orWhereIn('course_id', $courseIds))
            ->latest('publish_at')->latest('id')->limit(50)->get();

        return response()->json(['data' => $items->map(fn ($a) => [
            'uuid' => $a->uuid, 'title' => $a->title, 'body' => $a->body,
            'published_at' => ($a->publish_at ?? $a->created_at)->toIso8601String(),
        ])]);
    }
}
