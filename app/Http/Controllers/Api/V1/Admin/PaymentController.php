<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public static function query(Request $request)
    {
        return Payment::query()->with(['student.user', 'enrollment.course'])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->boolean('pending'), fn ($q) => $q->whereIn('status', DashboardController::PENDING))
            ->when($request->query('route'), fn ($q, $v) => $q->where('route', $v))
            ->when($request->query('student_uuid'), fn ($q, $v) => $q->whereHas('student', fn ($r) => $r->where('uuid', $v)))
            ->when($request->query('course_uuid'), fn ($q, $v) => $q->whereHas('enrollment.course', fn ($r) => $r->where('uuid', $v)))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('paid_on', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('paid_on', '<=', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where('reference', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->latest();
    }

    public function index(Request $request)
    {
        return PaymentResource::collection(self::query($request)->paginate(min(max((int) $request->query('per_page', 20), 1), 50)));
    }

    public function show(Payment $payment)
    {
        return new PaymentResource($payment->load(['student.user', 'enrollment.course', 'proofs', 'histories.changedBy']));
    }

    public function status(Request $request, Payment $payment)
    {
        $this->authorize('changeStatus', $payment);

        $data = $request->validate([
            'status' => ['required', Rule::enum(PaymentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = $this->payments->changeStatus(
            $payment, PaymentStatus::from($data['status']), $request->user(), $data['reason'] ?? null, $data['admin_note'] ?? null,
        );

        return new PaymentResource($payment->load(['student.user', 'enrollment.course', 'proofs', 'histories.changedBy']));
    }

    public function proof(Payment $payment, string $proof)
    {
        $p = $payment->proofs()->where('uuid', $proof)->firstOrFail();

        return response()->json(['data' => [
            'url' => URL::temporarySignedRoute('proofs.show', now()->addMinutes(5), ['proof' => $p->uuid]),
            'expires_in' => 300,
        ]]);
    }
}
