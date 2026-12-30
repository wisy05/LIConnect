<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Models\Student;
use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterStudentRequest extends FormRequest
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

            'matric_no' => [
                'required',
                'string',
                'regex:/^[A-Z]\d{9}$/i',
                Rule::unique(Student::class, 'matric_no'),
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                'ends_with:@student.utem.edu.my',
                Rule::unique(User::class, 'email'),
            ],

            'programme' => ['required', Rule::in(Lookups::programmeCodes())],

            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.ends_with' => 'Please use your UTeM student email (@student.utem.edu.my).',
            'matric_no.regex' => 'Matric number must look like B032520043.',
        ];
    }
}