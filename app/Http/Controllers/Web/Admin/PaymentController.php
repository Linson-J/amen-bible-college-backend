<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\Admin\PaymentController as ApiPayment;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        return view('admin.payments.index', [
            'payments' => ApiPayment::query($request)->paginate(20)->withQueryString(),
            'active' => $request->query('status'),
            'activeRoute' => $request->query('route'),
            'courses' => \App\Models\Course::orderBy('title')->get(['uuid', 'title']),
            // payments per route, honouring the current status tab
            'routeCounts' => Payment::query()
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->whereNotNull('route')->selectRaw('route, count(*) as c')->groupBy('route')->pluck('c', 'route'),
        ]);
    }

    public function show(Payment $payment)
    {
        $payment->load(['student.user', 'enrollment.course', 'proofs', 'histories.changedBy']);

        return view('admin.payments.show', [
            'payment' => $payment,
            'approvedSoFar' => Payment::where('enrollment_id', $payment->enrollment_id)
                ->where('status', PaymentStatus::Approved->value)->sum('amount'),
            'actions' => collect(PaymentStatus::cases())->filter(fn ($s) => $this->payments->canTransition($payment, $s, request()->user()))->values(),
        ]);
    }

    public function status(Request $request, Payment $payment)
    {
        $this->authorize('changeStatus', $payment);

        $data = $request->validate([
            'status' => ['required', Rule::enum(PaymentStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->payments->changeStatus($payment, PaymentStatus::from($data['status']), $request->user(), $data['reason'] ?? null, $data['admin_note'] ?? null);
        } catch (ApiException $e) {
            return back()->withErrors($e->errors ?: ['status' => $e->getMessage()]);
        }

        return back()->with('status', 'Payment updated.');
    }

    public function proof(Payment $payment, string $proof)
    {
        $p = $payment->proofs()->where('uuid', $proof)->firstOrFail();

        return redirect(URL::temporarySignedRoute('proofs.show', now()->addMinutes(5), ['proof' => $p->uuid]));
    }
}
