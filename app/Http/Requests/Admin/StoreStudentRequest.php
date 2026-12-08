<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Accept either a full international number ("+41791234567") or a country + national number
     * ("country_iso" = CH, "phone" = "79 123 45 67" or "079 123 45 67"), and normalise to E.164.
     */
    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone', ''));
        $iso = strtoupper((string) $this->input('country_iso', ''));
        $country = config("countries.$iso");

        $merge = [];
        if ($phone !== '' && ! str_starts_with($phone, '+') && $country) {
            $digits = ltrim(preg_replace('/\D+/', '', $phone), '0');
            $merge['phone'] = $country[1].$digits;
        } elseif ($phone === '') {
            $merge['phone'] = null;
        }
        if ($country && blank($this->input('country'))) {
            $merge['country'] = $country[0];
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email', 'required_without:phone'],
            'country_iso' => ['nullable', Rule::in(array_keys(config('countries')))],
            'phone' => ['nullable', 'string', 'regex:/^\+[1-9]\d{6,14}$/', 'unique:users,phone', 'required_without:email'],
            // the initial password is derived from this (DDMMYYYY), so it is required
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'church_name' => ['nullable', 'string', 'max:190'],
            'course_uuid' => ['nullable', 'uuid', 'exists:courses,uuid'],
            'start_date' => ['nullable', 'date', 'required_with:course_uuid'],
            'agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter the phone number with a country code, e.g. +41 79 123 45 67 (or pick the country and type the local number).',
            'date_of_birth.required' => 'Date of birth is required — it becomes the student\'s first password (DDMMYYYY).',
        ];
    }
}
