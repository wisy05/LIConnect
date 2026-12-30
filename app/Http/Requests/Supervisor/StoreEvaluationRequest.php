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
     * Evaluation criteria with their maximum marks.
     *
     * @var array<string, array{label: string, max: int}>
     */
    public const CRITERIA = [
        'a1' => [
            'label' => 'Knowledge and skills – Administration and management',
            'max' => 10,
        ],
        'a2' => [
            'label' => 'Knowledge and skills – Technical field',
            'max' => 20,
        ],
        'a3' => [
            'label' => 'Quantity of work output – Administration and management',
            'max' => 10,
        ],
        'a4' => [
            'label' => 'Quantity of work output – Technical field',
            'max' => 20,
        ],
        'a5' => [
            'label' => 'Quality of work output',
            'max' => 30,
        ],
        'b1' => [
            'label' => 'Trainee personality',
            'max' => 10,
        ],
        'c1' => [
            'label' => 'Commitment',
            'max' => 10,
        ],
    ];

    /**
     * Available job offer options.
     *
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
     * Drafts may be incomplete.
     * Submitted evaluations require every criterion and assessment field.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isDraft() ? 'nullable' : 'required';

        $rules = [
            'action' => ['required', 'in:draft,submit'],
            'ratings' => [$required, 'array'],
            'strengths' => [$required, 'string', 'max:2000'],
            'improvements' => [$required, 'string', 'max:2000'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'job_offer' => [
                $required,
                Rule::in(array_keys(self::JOB_OFFERS)),
            ],
        ];

        foreach (self::CRITERIA as $key => $criterion) {
            $rules["ratings.{$key}"] = [
                $required,
                'integer',
                'between:0,' . $criterion['max'],
            ];
        }

        return $rules;
    }

    /**
     * Custom attribute names for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(self::CRITERIA)
            ->mapWithKeys(fn (array $criterion, string $key): array => [
                "ratings.{$key}" => $criterion['label'],
            ])
            ->put('job_offer', 'job offer')
            ->all();
    }

    /**
     * Submitting is only allowed once the evaluation window has opened.
     * Drafts can be saved any time.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $placement = $this->user()
                    ->companySupervisor?->placements()
                    ->find($this->route('intern'));

                if (
                    $this->isDraft()
                    || ! $placement
                    || EvaluationController::isOpen($placement)
                ) {
                    return;
                }

                $validator->errors()->add(
                    'action',
                    'The final evaluation opens on '
                    . EvaluationController::opensOn($placement)->format('d M Y')
                    . '. You can save a draft until then.'
                );
            },
        ];
    }

    /**
     * Check whether the current action is saving a draft.
     */
    public function isDraft(): bool
    {
        return $this->input('action') === 'draft';
    }
}
