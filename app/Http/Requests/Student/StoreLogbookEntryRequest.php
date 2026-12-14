<?php

namespace App\Http\Requests\Student;

use App\Enums\LogbookStatus;
use App\Models\LogbookEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLogbookEntryRequest extends FormRequest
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
            'date' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'tasks' => ['required', 'string', 'max:5000'],
            'lessons' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
            'action' => ['required', 'in:draft,submit'],
        ];
    }

    /**
     * The date must fall inside the placement and must not already be verified.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $placement = $this->user()->student?->currentPlacement;

                if ($validator->errors()->has('date') || ! $placement) {
                    return;
                }

                $date = $this->date('date');

                if ($date->lt($placement->start_date) || $date->gt($placement->end_date)) {
                    $validator->errors()->add('date', 'The date must be within your internship period ('.$placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y').').');

                    return;
                }

                $verified = LogbookEntry::query()
                    ->where('placement_id', $placement->placement_id)
                    ->whereDate('entry_date', $date)
                    ->where('entry_status', LogbookStatus::Verified)
                    ->exists();

                if ($verified) {
                    $validator->errors()->add('date', 'The entry for this date is already verified and cannot be changed.');
                }
            },
        ];
    }
}
