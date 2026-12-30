<?php

namespace App\Http\Requests\Lecturer;

use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Up to three states, in order, where the lecturer would like to supervise.
 * The LI admin decides the final state based on the quota.
 */
class UpdateSupervisionStatesRequest extends FormRequest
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
            'choice_1' => ['nullable', 'required_with:choice_2,choice_3', Rule::in(Lookups::STATES)],
            'choice_2' => ['nullable', 'required_with:choice_3', Rule::in(Lookups::STATES), 'different:choice_1'],
            'choice_3' => ['nullable', Rule::in(Lookups::STATES), 'different:choice_1', 'different:choice_2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'choice_1.required_with' => 'Choose your 1st choice first.',
            'choice_2.required_with' => 'Choose your 2nd choice before a 3rd choice.',
            'choice_2.different' => 'Your 2nd choice must be a different state from your 1st choice.',
            'choice_3.different' => 'Your 3rd choice must be a different state from your other choices.',
        ];
    }
}
