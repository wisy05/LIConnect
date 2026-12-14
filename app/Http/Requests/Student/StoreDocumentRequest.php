<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'resume' => 'Resume',
        'letter' => 'Application letter',
        'transcript' => 'Transcript',
        'other' => 'Other',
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
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }
}
