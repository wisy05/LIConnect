<?php

namespace App\Http\Requests\Supervisor;

use App\Http\Controllers\Supervisor\EvaluationController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEvaluationRequest extends FormRequest
{
    /**
     * Rating criteria shown on the evaluation form, keyed by field name.
     *
     * @var array<string, string>
     */
    public const CRITERIA = [
        'technical' => 'Technical knowledge & skills',
        'quality' => 'Quality of work',
        'initiative' => 'Initiative & problem solving',
        'communication' => 'Communication',
        'teamwork' => 'Teamwork',
        'discipline' => 'Discipline & punctuality',
        'attitude' => 'Attitude & professionalism',
    ];

    /**
     * @var array<string, string>
     */
    public const JOB_OFFERS = [
        'full-time' => 'Yes – full-time offer',
        'contract' => 'Yes – contract / part-time offer',
        'maybe' => 'Maybe – after graduation',
        'no' => 'No',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drafts may be incomplete; a submitted evaluation needs every rating.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isDraft() ? 'nullable' : 'required';

        return [
            'action' => ['required', 'in:draft,submit'],
            'ratings' => [$required, 'array'],
            ...collect(self::CRITERIA)->mapWithKeys(fn (string $label, string $key): array => [
                "ratings.{$key}" => [$required, 'integer', 'between:1,5'],
            ])->all(),
            'strengths' => [$required, 'string', 'max:2000'],
            'improvements' => [$required, 'string', 'max:2000'],
            'job_offer' => [$required, Rule::in(array_keys(self::JOB_OFFERS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(self::CRITERIA)
            ->mapWithKeys(fn (string $label, string $key): array => ["ratings.{$key}" => $label])
            ->put('job_offer', 'job offer')
            ->all();
    }

    /**
     * Submitting is only allowed once the evaluation window has opened
     * (two weeks before the internship ends); drafts can be saved any time.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $placement = $this->user()->companySupervisor?->placements()->find($this->route('intern'));

                if ($this->isDraft() || ! $placement || EvaluationController::isOpen($placement)) {
                    return;
                }

                $validator->errors()->add('action', 'The final evaluation opens on '.EvaluationController::opensOn($placement)->format('d M Y').'. You can save a draft until then.');
            },
        ];
    }

    public function isDraft(): bool
    {
        return $this->input('action') === 'draft';
    }
}
