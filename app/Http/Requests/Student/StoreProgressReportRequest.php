<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProgressReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reports go to the faculty supervisor assigned to the student's placement.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $lecturerId = $this->user()->student?->currentPlacement?->lecturer_id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'supervisor' => ['required', Rule::in(array_filter([$lecturerId]))],
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $placement = $this->user()->student?->currentPlacement;

                if ($placement && $placement->progressReports()->count() >= count($placement->reportSchedule())) {
                    $validator->errors()->add('title', 'All progress reports for this internship have been submitted.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supervisor.in' => 'A faculty supervisor has not been assigned to your placement yet.',
        ];
    }
}
