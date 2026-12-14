<?php

namespace App\Http\Requests\Student;

use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequestRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'ssm_no' => ['required', 'string', 'max:50'],
            'industry' => ['required', Rule::in(Lookups::INDUSTRIES)],
            'address' => ['required', 'string', 'max:1000'],
            'contact_person' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'website' => ['nullable', 'url', 'max:255'],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
