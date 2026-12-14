<?php

namespace App\Http\Requests\Student;

use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:20'],
            'programme' => ['required', Rule::in(Lookups::programmeCodes())],
            'cgpa' => ['required', 'numeric', 'between:0,4'],
            'session' => ['required', Rule::in(array_keys(Lookups::SESSIONS))],
        ];
    }
}
