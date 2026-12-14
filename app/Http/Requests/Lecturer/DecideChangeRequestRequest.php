<?php

namespace App\Http\Requests\Lecturer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideChangeRequestRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const DECISIONS = [
        'approve' => 'Approve',
        'reject' => 'Reject',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remarks are recorded in CHANGE_APPROVAL; a rejection must explain why.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(array_keys(self::DECISIONS))],
            'remarks' => ['nullable', 'required_if:decision,reject', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'remarks.required_if' => 'Add remarks explaining why the request is rejected.',
        ];
    }
}
