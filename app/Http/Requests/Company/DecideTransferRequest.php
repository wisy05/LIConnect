<?php

namespace App\Http\Requests\Company;

use App\Models\CompanySupervisor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Supervisor (from this company) and report date are only needed when confirming.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:confirm,reject'],
            'supervisor' => ['required_if:decision,confirm', 'nullable', 'integer', Rule::exists(CompanySupervisor::class, 'company_sv_id')->where('company_id', $this->user()->company?->company_id)],
            'report_date' => ['required_if:decision,confirm', 'nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
