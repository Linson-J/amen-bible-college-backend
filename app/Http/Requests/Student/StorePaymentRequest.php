<?php

namespace App\Http\Requests\Student;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->student !== null;
    }

    public function rules(): array
    {
        $currencies = array_filter(array_map('trim', explode(',', (string) env('ALLOWED_CURRENCIES', 'CHF,EUR,INR'))));

        return [
            'route' => ['required', Rule::enum(PaymentRoute::class)],
            'pastor_name' => ['nullable', 'required_if:route,pastor', 'string', 'max:150'],
            'enrollment_uuid' => ['nullable', 'uuid'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'currency' => ['required', 'string', Rule::in($currencies)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_\/ ]+$/'],
            'paid_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.now()->subDays(365)->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
            'proofs' => [
                Rule::requiredIf(fn () => $this->input('method') !== PaymentMethod::Cash->value),
                'nullable', 'array', 'max:3',
            ],
            'proofs.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120'],
            'resubmission_of_uuid' => ['nullable', 'uuid'],
        ];
    }
}
