<?php

namespace App\Http\Requests\Company;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->company !== null;
    }

    /**
     * Drafts may be saved incomplete; publishing requires every field. The
     * branch must be an active branch of the signed-in company.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->input('action') === 'draft' ? 'nullable' : 'required';

        return [
            'title' => ['required', 'string', 'max:150'],
            'branch' => [$required, 'integer', Rule::exists('COMPANY_BRANCH', 'branch_id')
                ->where('company_id', $this->user()->company->company_id)
                ->where('branch_status', 'active')],
            'vacancies' => [$required, 'integer', 'min:1', 'max:50'],
            'description' => [$required, 'string', 'max:5000'],
            'requirements' => [$required, 'string', 'max:5000'],
            'allowance' => ['nullable', 'integer', 'min:0'],
            'deadline' => [$required, 'date'],
            'start_date' => [$required, 'date'],
            'end_date' => [$required, 'date', 'after:start_date'],
            'action' => ['required', 'in:draft,publish'],
        ];
    }
}
