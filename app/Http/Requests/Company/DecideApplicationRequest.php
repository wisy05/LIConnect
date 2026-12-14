<?php

namespace App\Http\Requests\Company;

use App\Enums\ApplicationStatus;
use App\Models\Placement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DecideApplicationRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const DECISIONS = [
        'shortlist' => 'Shortlist for interview',
        'interview' => 'Schedule interview',
        'accept' => 'Accept',
        'reject' => 'Reject',
    ];

    /**
     * Status saved on the application for each decision.
     *
     * @var array<string, ApplicationStatus>
     */
    public const STATUSES = [
        'shortlist' => ApplicationStatus::Shortlisted,
        'interview' => ApplicationStatus::Interview,
        'accept' => ApplicationStatus::Accepted,
        'reject' => ApplicationStatus::Rejected,
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(array_keys(self::DECISIONS))],
            'interview_at' => ['nullable', 'required_if:decision,interview', 'date', 'after:now'],
            'interview_location' => ['nullable', 'string', 'max:255'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Once the student is placed, the decision can no longer change.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (Placement::query()->where('application_id', $this->route('application')->application_id)->exists()) {
                    $validator->errors()->add('decision', 'This student has already been placed; the decision cannot be changed.');
                }
            },
        ];
    }
}
