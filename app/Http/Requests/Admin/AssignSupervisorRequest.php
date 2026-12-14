<?php

namespace App\Http\Requests\Admin;

use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Support\SupervisorAllocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignSupervisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * "students" are placement ids without a faculty supervisor.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'students' => ['required', 'array', 'min:1'],
            'students.*' => ['integer', Rule::exists(Placement::class, 'placement_id')->whereNull('lecturer_id')],
            'lecturer' => ['required', 'integer', Rule::exists(FacultySupervisor::class, 'lecturer_id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'students.required' => 'Select at least one student to assign.',
            'students.*.exists' => 'One of the selected students already has a faculty supervisor.',
        ];
    }

    /**
     * One faculty, one state, and the SVF's quota.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $faculty = $this->user()->managedFaculty();
                $allocation = SupervisorAllocation::forFaculty($faculty);
                $placements = $allocation->placements->whereIn('placement_id', array_map('intval', $this->input('students')));
                $lecturer = $allocation->lecturers->firstWhere('lecturer_id', (int) $this->input('lecturer'));

                if ($placements->count() !== count($this->input('students'))) {
                    $validator->errors()->add('students', 'You can only assign current students of your faculty.');

                    return;
                }

                if ($lecturer === null) {
                    $validator->errors()->add('lecturer', 'Choose a faculty supervisor from your faculty.');

                    return;
                }

                $states = $placements->map(fn (Placement $placement): ?string => $placement->state())->unique();

                if ($states->contains(null)) {
                    $validator->errors()->add('students', 'Some selected students have no placement state yet (the company branch has no state).');

                    return;
                }

                if ($states->count() > 1) {
                    $validator->errors()->add('students', 'Select students from one state only – a faculty supervisor supervises students in the same state ('.$states->sort()->implode(', ').' selected).');

                    return;
                }

                $state = $states->first();
                $zone = $allocation->zoneOf($lecturer);

                if ($zone !== null && $zone !== $state) {
                    $validator->errors()->add('lecturer', "{$lecturer->full_name} supervises students in {$zone}. Choose a faculty supervisor for {$state}.");

                    return;
                }

                $quota = $allocation->quota();
                $free = $quota - $allocation->loadOf($lecturer);

                if ($placements->count() > $free) {
                    $validator->errors()->add('lecturer', sprintf(
                        '%s can only take %d more student(s) (quota %d per supervisor).',
                        $lecturer->full_name,
                        max(0, $free),
                        $quota,
                    ));
                }
            },
        ];
    }
}
