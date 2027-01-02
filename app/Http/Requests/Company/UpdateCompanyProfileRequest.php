<?php

namespace App\Http\Requests\Company;

use App\Models\Company;
use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyProfileRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:150'],
            'ssm_no' => ['required', 'string', 'max:30', Rule::unique(Company::class, 'ssm_no')->ignore($this->user()->company?->company_id, 'company_id')],
            'industry' => ['required', Rule::in(Lookups::INDUSTRIES)],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'about' => ['nullable', 'string', 'max:3000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }
}
