<?php

namespace App\Http\Requests\Student;

use App\Enums\PositionStatus;
use App\Models\Application;
use App\Models\InternshipPosition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreApplicationRequest extends FormRequest
{
    /**
     * Back to the company page with the apply modal open again.
     */
    protected function getRedirectUrl(): string
    {
        return route('student.companies.show', $this->route('company')).'#apply-'.$this->integer('position_id');
    }

    public function authorize(): bool
    {
        return $this->user()->student !== null;
    }

    /**
     * The position must be open and belong to the company in the URL; the
     * attachments must be the student's own resume and application letter.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */

public function rules(): array
{
    $studentId = $this->user()->student->student_id;

    return [
        'position_id' => [
            'required',
            'integer',
            Rule::exists(InternshipPosition::class, 'position_id')
                ->where('company_id', $this->route('company')->company_id)
                ->where('position_status', PositionStatus::Open->value)
                ->where(fn (QueryBuilder $query) => $query
                    ->whereNull('application_deadline')
                    ->orWhereDate('application_deadline', '>=', today()->toDateString())),
        ],

        'resume_id' => [
            'required',
            'integer',
            Rule::exists('sqlsrv.STUDENT_DOCUMENT', 'document_id')
                ->where('student_id', $studentId)
                ->where('document_type', 'resume'),
        ],

        'letter_id' => [
            'required',
            'integer',
            Rule::exists('sqlsrv.STUDENT_DOCUMENT', 'document_id')
                ->where('student_id', $studentId)
                ->where('document_type', 'letter'),
        ],

        'message' => ['nullable', 'string', 'max:2000'],
    ];
}

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $alreadyApplied = Application::query()
                    ->where('student_id', $this->user()->student->student_id)
                    ->where('position_id', $this->integer('position_id'))
                    ->exists();

                if ($alreadyApplied) {
                    $validator->errors()->add('position_id', 'You have already applied for this position.');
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
            'position_id.exists' => 'This position is closed. The application deadline has passed or the company stopped hiring.',
            'resume_id.exists' => 'Choose one of your uploaded resumes.',
            'letter_id.exists' => 'Choose one of your application letters.',
        ];
    }
}
