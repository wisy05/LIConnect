<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DecideClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Approvals need an expected payment date; rejections need a reason.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'expected_payment_date' => ['nullable', 'required_if:decision,approve', 'date', 'after_or_equal:today'],
            'remarks' => ['nullable', 'required_if:decision,reject', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expected_payment_date.required_if' => 'Set the expected payment date before approving.',
            'remarks.required_if' => 'Add remarks explaining why the claim is rejected.',
        ];
    }
}
