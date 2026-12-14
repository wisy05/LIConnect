<?php

namespace App\Http\Requests\Lecturer;

use App\Models\Placement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const MODES = [
        'online' => 'Online (video call)',
        'physical' => 'Physical (on-site)',
    ];

    /**
     * Re-open the modal when validation fails.
     */
    protected function getRedirectUrl(): string
    {
        return route('lecturer.visits.index').'#record-visit';
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Online visits need a meeting link.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student' => ['required', 'integer', Rule::exists(Placement::class, 'placement_id')->where('lecturer_id', $this->user()?->lecturer?->lecturer_id)],
            'mode' => ['required', Rule::in(array_keys(self::MODES))],
            'visit_at' => ['required', 'date'],
            'meeting_link' => ['nullable', 'required_if:mode,online', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'visit_at' => 'visit date & time',
        ];
    }
}
