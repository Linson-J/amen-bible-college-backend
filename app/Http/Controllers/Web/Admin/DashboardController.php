<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Api\V1\Admin\DashboardController as ApiDashboard;
use App\Http\Controllers\Controller;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'stats' => ApiDashboard::stats(),
            'needsAction' => Payment::with(['student.user'])
                ->whereIn('status', [PaymentStatus::Submitted->value, PaymentStatus::ReceivedByPastor->value])
                ->latest()->limit(10)->get(),
        ]);
    }
}
