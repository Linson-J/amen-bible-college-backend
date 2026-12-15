<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StorePaymentRequest;
use App\Http\Resources\Student\PaymentResource;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);
        $query = $request->user()->student->submittedPayments()->with(['enrollment.course', 'proofs']);
        if ($request->filled('enrollment_uuid')) {
            $query->whereHas('enrollment', fn ($q) => $q->where('uuid', $request->query('enrollment_uuid')));
        }
        $page = $query->latest()->paginate($perPage);

        return PaymentResource::collection($page)->additional(['meta' => [
            'current_page' => $page->currentPage(), 'per_page' => $page->perPage(),
            'total' => $page->total(), 'last_page' => $page->lastPage(),
        ]]);
    }

    public function store(StorePaymentRequest $request)
    {
        $student = $request->user()->student;
        $data = $request->validated();

        if (! empty($data['enrollment_uuid'])) {
            $enrollment = $student->enrollments()->where('uuid', $data['enrollment_uuid'])
                ->where('status', EnrollmentStatus::Active->value)->first();
            if (! $enrollment) {
                throw new ApiException('validation_error', 'Invalid enrollment.', 422, ['enrollment_uuid' => ['Invalid enrollment.']]);
            }
            $data['enrollment_id'] = $enrollment->id;
            $this->guardAgainstOverpaying($enrollment, $data);
        }

        if (! empty($data['resubmission_of_uuid'])) {
            $previous = $student->submittedPayments()->where('uuid', $data['resubmission_of_uuid'])
                ->where('status', PaymentStatus::Rejected->value)->first();
            if (! $previous) {
                throw new ApiException('validation_error', 'Invalid resubmission.', 422, ['resubmission_of_uuid' => ['Only your rejected payments can be resubmitted.']]);
            }
            $data['resubmission_of_id'] = $previous->id;
        }

        $key = $request->header('Idempotency-Key');
        if ($key !== null && ! preg_match('/^[0-9a-fA-F-]{36}$/', $key)) {
            throw new ApiException('validation_error', 'Idempotency-Key must be a UUID.', 422);
        }

        $payment = $this->payments->create($student, $data, $request->file('proofs', []), $key);

        return (new PaymentResource($payment->load(['enrollment.course', 'proofs'])))
            ->response()->setStatusCode($payment->wasRecentlyCreated ? 201 : 200);
    }

    /** A payment may be partial, but never more than what is still owed (agreed fee - approved - pending). */
    private function guardAgainstOverpaying(Enrollment $enrollment, array $data): void
    {
        $fee = $enrollment->feeSummary();
        if ($fee['outstanding'] === null) {
            return; // no fee agreed yet: nothing to check against
        }
        if (strtoupper($data['currency']) !== $enrollment->currency) {
            throw new ApiException('validation_error', "This course is paid in {$enrollment->currency}.", 422, ['currency' => ["Use {$enrollment->currency} for this course."]]);
        }
        if ((float) $data['amount'] > (float) $fee['outstanding']) {
            throw new ApiException('amount_exceeds_balance', "The amount is more than the balance still to pay ({$fee['outstanding']} {$enrollment->currency}).", 422, [
                'amount' => ["The most you can pay now is {$fee['outstanding']} {$enrollment->currency}."],
            ]);
        }
    }

    public function show(Request $request, string $payment)
    {
        $model = $this->owned($request, $payment)->load(['enrollment.course', 'proofs']);

        return new PaymentResource($model);
    }

    public function proof(Request $request, string $payment, string $proof)
    {
        $model = $this->owned($request, $payment);
        $proofModel = $model->proofs()->where('uuid', $proof)->firstOrFail();

        return response()->json(['data' => [
            'url' => URL::temporarySignedRoute('proofs.show', now()->addMinutes(5), ['proof' => $proofModel->uuid]),
            'expires_in' => 300,
        ]]);
    }

    /** Resolve through the student's own relation → other students' payments are a 404, never a 403. */
    private function owned(Request $request, string $uuid): Payment
    {
        return $request->user()->student->submittedPayments()->where('uuid', $uuid)->firstOrFail();
    }

    public static function streamProof(PaymentProof $proof)
    {
        return Storage::disk($proof->disk)->response($proof->path, null, ['Content-Type' => $proof->mime, 'X-Content-Type-Options' => 'nosniff']);
    }
}
