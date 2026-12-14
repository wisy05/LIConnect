<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DecidePlacementChangeRequest extends FormRequest
{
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
            'decision' => ['required', 'in:approve,reject'],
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
