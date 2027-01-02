<?php

namespace App\Http\Requests\Student;

use App\Models\Company;
use App\Models\InternshipPosition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationLetterRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const LANGUAGES = [
        'en' => 'English',
        'ms' => 'Bahasa Melayu',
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
            'company' => ['required', 'integer', Rule::exists(Company::class, 'company_id')->where('approval_status', 'approved')],
            'position' => ['required', 'integer', Rule::exists(InternshipPosition::class, 'position_id')->where('company_id', $this->integer('company'))],
            'addressee' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'language' => ['required', Rule::in(array_keys(self::LANGUAGES))],
        ];
    }
}
