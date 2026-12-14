<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\UserController;
use App\Models\Student;
use App\Models\User;
use App\Support\Lookups;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Students need their matric no. The role can only be chosen when the
     * account is created.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $role = $user?->role->value ?? $this->input('role');
        $managed = $this->user()->managedFaculty();

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique(User::class, 'email')->ignore($user?->user_id, 'user_id')],
            'role' => $user ? ['prohibited'] : ['required', Rule::in(UserController::CREATABLE_ROLES)],
            'identifier' => [
                Rule::requiredIf($role === UserRole::Student->value),
                'nullable',
                'string',
                'max:20',
                Rule::unique(Student::class, 'matric_no')->ignore($user?->student?->student_id, 'student_id'),
            ],
            // An admin of one faculty always gives accounts their own faculty.
            'faculty' => [
                Rule::requiredIf($managed === null && in_array($role, [UserRole::Student->value, UserRole::FacultySupervisor->value], true)),
                'nullable',
                Rule::in($managed ? [$managed] : array_keys(Lookups::FACULTIES)),
            ],
            'status' => ['required', Rule::in(array_column(AccountStatus::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'identifier' => 'matric no.',
        ];
    }
}
