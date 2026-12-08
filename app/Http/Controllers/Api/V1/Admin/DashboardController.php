<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Student;

class DashboardController extends Controller
{
    public static function stats(): array
    {
        $byStatus = Payment::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return [
            'students' => [
                'active' => Student::whereHas('user', fn ($u) => $u->where('status', 'active'))->count(),
                'inactive' => Student::whereHas('user', fn ($u) => $u->where('status', 'inactive'))->count(),
            ],
            'active_enrollments' => Enrollment::where('status', EnrollmentStatus::Active->value)->count(),
            'payments' => collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all(),
            'approved_this_month' => Payment::where('status', PaymentStatus::Approved->value)
                ->where('status_changed_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    public function __invoke()
    {
        return response()->json(['data' => array_merge(self::stats(), [
            'recent_activity' => AuditLog::with('actor:id,name')->latest('id')->limit(15)->get()
                ->map(fn ($l) => ['action' => $l->action, 'actor' => $l->actor?->name, 'at' => $l->created_at?->toIso8601String()]),
        ])]);
    }
}
