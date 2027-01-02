<?php

namespace App\Http\Requests\Student;

use App\Enums\RequestStatus;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\PlacementChangeRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePlacementChangeRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'branch' => 'Change of branch (same company)',
        'company' => 'Change of company',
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
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'company' => ['required', 'integer', Rule::exists(Company::class, 'company_id')->where('approval_status', 'approved')],
            'branch' => ['required', 'integer', Rule::exists(CompanyBranch::class, 'branch_id')->where('company_id', $this->integer('company'))],
            'supervisor' => ['nullable', 'string', 'max:100'],
            'effective_date' => ['required', 'date', 'after:today'],
            'justification' => ['required', 'string', 'max:3000'],
            'document' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'action' => ['required', 'in:draft,submit'],
        ];
    }

    /**
     * A branch change must stay in the same company and move to a different
     * branch; only one request may be in progress at a time.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $placement = $this->user()->student?->currentPlacement;

                if (! $placement || $validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('type') === 'branch' && $this->integer('company') !== $placement->company_id) {
                    $validator->errors()->add('company', 'A change of branch must stay with your current company.');
                }

                if ($this->input('type') === 'company' && $this->integer('company') === $placement->company_id) {
                    $validator->errors()->add('company', 'Choose a different company, or change the type to "Change of branch".');
                }

                if ($this->integer('branch') === $placement->branch_id) {
                    $validator->errors()->add('branch', 'This is already your current branch.');
                }

                if ($this->input('action') === 'submit' && ! $placement->lecturer_id) {
                    $validator->errors()->add('type', 'A faculty supervisor must be assigned to your placement before you can submit a change request.');
                }

                $inProgress = PlacementChangeRequest::query()
                    ->where('placement_id', $placement->placement_id)
                    ->where('request_status', RequestStatus::Pending)
                    ->exists();

                if ($this->input('action') === 'submit' && $inProgress) {
                    $validator->errors()->add('type', 'You already have a placement change request in progress.');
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
            'branch.exists' => 'Choose a branch of the selected company.',
        ];
    }
}
