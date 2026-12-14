<?php

namespace App\Http\Requests\Lecturer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReviewProgressReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Feedback is required when a report goes back to the student for revision.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,return'],
            'feedback' => ['nullable', 'required_if:decision,return', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'feedback.required_if' => 'Tell the student what to revise before returning the report.',
        ];
    }
}
