<?php

namespace App\Http\Requests\Company;

use App\Enums\ApplicationStatus;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Models\Placement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ConfirmPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->company !== null;
    }

    /**
     * Branch and supervisor must belong to the signed-in company.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = $this->user()->company->company_id;

        return [
            'branch' => ['required', 'integer', Rule::exists(CompanyBranch::class, 'branch_id')->where('company_id', $companyId)->where('branch_status', 'active')],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'supervisor' => ['required', 'integer', Rule::exists(CompanySupervisor::class, 'company_sv_id')->where('company_id', $companyId)],
        ];
    }

    /**
     * Only accepted applications that are not placed yet can be confirmed.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $application = $this->route('application');

                if ($application->application_status !== ApplicationStatus::Accepted) {
                    $validator->errors()->add('branch', 'Only accepted applications can be confirmed as placements.');
                }

                if (Placement::query()->where('application_id', $application->application_id)->exists()) {
                    $validator->errors()->add('branch', 'This student has already been placed.');
                }
            },
        ];
    }
}
