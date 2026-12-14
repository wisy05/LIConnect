<?php

namespace App\Http\Requests\Lecturer;

use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLecturerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * preferred_state: where the lecturer would like to supervise; the LI
     * admin decides the final state based on the quota.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'office' => ['nullable', 'string', 'max:150'],
            'preferred_state' => ['nullable', Rule::in(Lookups::STATES)],
        ];
    }
}
