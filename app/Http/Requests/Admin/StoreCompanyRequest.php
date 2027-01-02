<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestStatus;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\User;
use App\Support\CompanyDatabase;
use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCompanyRequest extends FormRequest
{
    /**
     * COMPANY.approval_status values the admin can choose.
     *
     * @var array<string, string>
     */
    public const APPROVAL_STATUSES = [
        'approved' => 'Approved (visible to students)',
        'hidden' => 'Approved (hidden from students)',
    ];

    /**
     * The teammate's database has no "hidden" status.
     *
     * @return array<string, string>
     */
    public static function approvalStatuses(): array
    {
        return CompanyDatabase::isExternal()
            ? Arr::except(self::APPROVAL_STATUSES, 'hidden')
            : self::APPROVAL_STATUSES;
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * "source" is "direct" or the id of a pending student company request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::when(
                $this->input('source') !== 'direct',
                [Rule::exists(CompanyRequest::class, 'company_request_id')->where('request_status', RequestStatus::Pending->value)],
            )],
            'name' => ['required', 'string', 'max:150', Rule::unique(Company::class, 'company_name')],
            'ssm_no' => ['required', 'string', 'max:30', Rule::unique(Company::class, 'ssm_no')],
            'industry' => ['required', Rule::in(Lookups::INDUSTRIES)],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'website' => ['nullable', 'url', 'max:200'],
            'approval_status' => ['required', Rule::in(array_keys(self::approvalStatuses()))],
            'certificate' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'branches' => ['nullable', 'array'],
            'branches.*.name' => ['required', 'string', CompanyDatabase::isExternal() ? 'max:100' : 'max:150'],
            'branches.*.address' => ['nullable', 'string', 'max:255'],
            'hr_name' => ['required', 'string', 'max:100'],
            'hr_email' => ['required', 'email', 'max:150', Rule::unique(User::class, 'email')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'This company is already registered.',
            'ssm_no.unique' => 'A company with this SSM number is already registered.',
            'hr_email.unique' => 'This email already has a LIConnect account.',
            'source.exists' => 'The selected student request has already been decided.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ssm_no' => 'SSM registration no.',
            'hr_name' => 'HR contact name',
            'hr_email' => 'HR login email',
            'branches.*.name' => 'branch name',
        ];
    }

    /**
     * A student request can only be used by an admin of the student's faculty.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('source') !== 'direct' && ! $validator->errors()->has('source') && $this->sourceRequest() === null) {
                    $validator->errors()->add('source', 'The selected student request is not from your faculty.');
                }
            },
        ];
    }

    /**
     * The student request this company comes from, if any (only the admin's faculty).
     */
    public function sourceRequest(): ?CompanyRequest
    {
        return $this->input('source') === 'direct'
            ? null
            : CompanyRequest::query()->inFaculty($this->user()->managedFaculty())->find((int) $this->input('source'));
    }
}
