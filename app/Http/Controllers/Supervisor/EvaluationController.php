<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\EvaluationStatus;
use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Http\Requests\Supervisor\StoreEvaluationRequest;
use App\Models\PerformanceEvaluation;
use App\Models\Placement;
use App\Models\UserNotification;
use App\Support\EvaluationScore;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends Controller
{
    use ResolvesSupervisor;

    public const OPENS_DAYS_BEFORE_END = 14;

    /**
     * Get the date when the final evaluation becomes available.
     */
    public static function opensOn(Placement $placement): CarbonInterface
    {
        return $placement->end_date->copy()->subDays(
            self::OPENS_DAYS_BEFORE_END
        );
    }

    /**
     * Check whether the final evaluation is open.
     */
    public static function isOpen(Placement $placement): bool
    {
        return today()->gte(self::opensOn($placement))
            && in_array(
                $placement->placement_status,
                [
                    PlacementStatus::Active,
                    PlacementStatus::Completed,
                ],
                true
            );
    }

    /**
     * Check whether an evaluation is due.
     */
    public static function isDue(Placement $placement): bool
    {
        return self::isOpen($placement)
            && ! $placement->evaluations->contains(
                'evaluation_status',
                EvaluationStatus::Submitted
            );
    }

    /**
     * Identify evaluations created using the previous rubric.
     *
     * Historical evaluations must remain out of 100.
     */
    private function isLegacyEvaluation(
        ?PerformanceEvaluation $evaluation
    ): bool {
        if (! $evaluation || $evaluation->scores->isEmpty()) {
            return false;
        }

        $oldCriteria = [
            'technical',
            'quality',
            'initiative',
            'communication',
            'teamwork',
            'discipline',
            'attitude',
        ];

        return $evaluation->scores->contains(
            fn ($score): bool => in_array(
                $score->criteria_name,
                $oldCriteria,
                true
            )
        );
    }

    /**
     * Evaluation records page.
     */
    public function index(Request $request): View
    {
        $placements = $this->interns($request)
            ->with([
                'student.user',
                'application.position',
                'evaluations.scores',
            ])
            ->get()
            ->filter(
                fn (Placement $placement): bool =>
                    self::isOpen($placement)
                    || $placement->evaluations->isNotEmpty()
            )
            ->sortBy(
                fn (Placement $placement): string =>
                    (self::isDue($placement) ? '0' : '1')
                    . $placement->end_date->format('Ymd')
            )
            ->values();

        $submitted = $placements
            ->map(
                fn (Placement $placement) =>
                    $placement->evaluations
                        ->sortByDesc('evaluation_id')
                        ->firstWhere(
                            'evaluation_status',
                            EvaluationStatus::Submitted
                        )
            )
            ->filter();

        $newSubmitted = $submitted->filter(
            fn (PerformanceEvaluation $evaluation): bool =>
                ! $this->isLegacyEvaluation($evaluation)
        );

        $due = $placements->filter(
            fn (Placement $placement): bool =>
                self::isDue($placement)
        );

        return view('supervisor.evaluations.index', [
            'stats' => [
                [
                    'icon' => 'clock',
                    'label' => 'Due',
                    'value' => (string) $due->count(),
                    'hint' => $due->isNotEmpty()
                        ? $due->pluck('student.full_name')->implode(', ')
                        : 'Nothing due',
                ],
                [
                    'icon' => 'check-circle',
                    'label' => 'Submitted',
                    'value' => (string) $submitted->count(),
                    'hint' => $submitted->isNotEmpty()
                        ? 'Since '.$submitted->min('submitted_date')->format('Y')
                        : 'None yet',
                ],
                [
                    'icon' => 'star',
                    'label' => 'Average score',
                    'value' => $newSubmitted->isNotEmpty()
                        ? (string) round(
                            $newSubmitted->avg('performance_score')
                        )
                        : '—',
                    'hint' => 'Out of 110 (new rubric)',
                ],
            ],

            'records' => $placements->map(
                function (Placement $placement): array {
                    $evaluation = $placement->evaluations
                        ->sortByDesc('evaluation_id')
                        ->first();

                    $isSubmitted = $evaluation?->evaluation_status
                        === EvaluationStatus::Submitted;

                    $isLegacy = $this->isLegacyEvaluation($evaluation);

                    return [
                        'id' => $placement->placement_id,

                        'initials' => $placement->student->user->initials(),

                        'name' => $placement->student->full_name,

                        'meta' => $placement->student->programme
                            .' · '.$this->positionTitle($placement),

                        'period' => $placement->start_date->format('d M y')
                            .' – '.$placement->end_date->format('d M y'),

                        'score' => $isSubmitted
                            ? (int) round(
                                (float) $evaluation->performance_score
                            )
                            : null,

                        'score_max' => $isLegacy ? 100 : 110,

                        'is_legacy' => $isLegacy,

                        'submitted' => $isSubmitted
                            ? $evaluation->submitted_date->format('d M Y')
                            : null,

                        'status' => $isSubmitted
                            ? 'Submitted'
                            : ($evaluation ? 'Draft' : 'Pending'),
                    ];
                }
            )->all(),
        ]);
    }

    /**
     * Open the evaluation form.
     */
    public function create(
        Request $request,
        int $intern
    ): View|RedirectResponse {
        $placement = $this->intern($request, $intern);

        if ($this->submittedEvaluation($placement)) {
            return redirect()->route(
                'supervisor.evaluations.show',
                $placement->placement_id
            );
        }

        return $this->form($placement, readOnly: false);
    }

    /**
     * Display a submitted evaluation.
     */
    public function show(Request $request, int $intern): View
    {
        $placement = $this->intern($request, $intern);

        abort_unless(
            $this->submittedEvaluation($placement),
            404
        );

        return $this->form($placement, readOnly: true);
    }

    /**
     * Save a draft or submit the final evaluation.
     */
    public function store(
        StoreEvaluationRequest $request,
        int $intern
    ): RedirectResponse {
        $placement = $this->intern($request, $intern);

        abort_if(
            $this->submittedEvaluation($placement) !== null,
            403,
            'This evaluation has already been submitted.'
        );

        $isDraft = $request->isDraft();

        $ratings = array_filter(
            $request->validated('ratings') ?? [],
            fn ($rating): bool => $rating !== null
        );

        DB::connection(
            (new PerformanceEvaluation)->getConnectionName()
        )->transaction(function () use (
            $request,
            $placement,
            $isDraft,
            $ratings
        ): void {
            $evaluation = $placement->evaluations()
                ->where(
                    'evaluation_status',
                    EvaluationStatus::Draft
                )
                ->first()
                ?? new PerformanceEvaluation([
                    'placement_id' => $placement->placement_id,
                ]);

            $evaluation->fill([
                'company_sv_id' => $this->supervisor(
                    $request
                )->company_sv_id,

                // Raw score out of 110.
                'performance_score' => EvaluationScore::score($ratings),

                'strengths' => $request->validated('strengths'),

                'improvements' => $request->validated('improvements'),

                'comments' => $request->validated('comments'),

                'job_offer' => $request->validated('job_offer'),

                'evaluation_status' => $isDraft
                    ? EvaluationStatus::Draft
                    : EvaluationStatus::Submitted,
            ]);

            $evaluation->submitted_date = now();

            $evaluation->save();

            // Replace the saved criterion scores.
            $evaluation->scores()->delete();

            foreach ($ratings as $criterion => $score) {
                $evaluation->scores()->create([
                    'criteria_name' => $criterion,
                    'score' => $score,
                ]);
            }

            // Notify the faculty supervisor after final submission.
            if (! $isDraft && $placement->lecturer) {
                UserNotification::send(
                    $placement->lecturer->user_id,

                    'Company evaluation submitted for '
                        .$placement->student->full_name,

                    $this->supervisor($request)->full_name
                        .' submitted the final performance evaluation.',

                    'evaluation_submitted',

                    $evaluation->evaluation_id,

                    [
                        'Student' => $placement->student->full_name
                            .' ('.$placement->student->matric_no.')',

                        'Company' => $placement->company->company_name,

                        'Score' => round(
                            (float) $evaluation->performance_score
                        ).' / 110 (grade '
                            .EvaluationScore::grade(
                                (int) $evaluation->performance_score
                            ).')',

                        'Job offer' => $evaluation->job_offer,

                        'Strengths' => $evaluation->strengths,

                        'Areas to improve' => $evaluation->improvements,

                        'Overall comments' => $evaluation->comments,

                        'Evaluated by' => $this->supervisor(
                            $request
                        )->full_name,
                    ],

                    route(
                        'lecturer.students.show',
                        $placement->placement_id
                    )
                );
            }
        });

        if ($isDraft) {
            return redirect()
                ->route(
                    'supervisor.evaluations.create',
                    $placement->placement_id
                )
                ->with('status', 'Evaluation draft saved.');
        }

        return redirect()
            ->route('supervisor.evaluations.index')
            ->with(
                'status',
                'Evaluation submitted to the faculty supervisor.'
            );
    }

    /**
     * Find an already submitted evaluation.
     */
    private function submittedEvaluation(
        Placement $placement
    ): ?PerformanceEvaluation {
        return $placement->evaluations()
            ->where(
                'evaluation_status',
                EvaluationStatus::Submitted
            )
            ->first();
    }

    /**
     * Prepare evaluation information for the Blade form.
     */
    private function form(
        Placement $placement,
        bool $readOnly
    ): View {
        $evaluation = $placement->evaluations()
            ->with('scores')
            ->orderByDesc('evaluation_id')
            ->first();

        $isLegacy = $this->isLegacyEvaluation($evaluation);

        $logbook = $placement->logbookEntries()->get();

        $workingDays = max(
            1,
            (int) $placement->start_date->diffInWeekdays(
                min($placement->end_date, today())
            )
        );

        return view('supervisor.evaluations.form', [
            'evaluation' => [
                'id' => $placement->placement_id,

                'name' => $placement->student->full_name,

                'position' => $this->positionTitle($placement),

                'period' => $placement->start_date->format('d M')
                    .' – '.$placement->end_date->format('d M Y'),

                'faculty_supervisor' => $placement->lecturer?->full_name
                    ?? 'Not assigned',

                'ratings' => $evaluation?->scores
                    ->mapWithKeys(
                        fn ($score): array => [
                            $score->criteria_name => (int) $score->score,
                        ]
                    )
                    ->all() ?? [],

                'performance_score' => $evaluation?->performance_score,

                'is_legacy' => $isLegacy,

                'strengths' => $evaluation?->strengths,

                'improvements' => $evaluation?->improvements,

                'comments' => $evaluation?->comments,

                'job_offer' => $evaluation?->job_offer,

                'logbook_verified' => $logbook
                    ->where(
                        'entry_status',
                        LogbookStatus::Verified
                    )
                    ->count().' / 120 days',

                'attendance' => min(
                    100,
                    (int) round(
                        $logbook
                            ->where(
                                'entry_status',
                                '!=',
                                LogbookStatus::Draft
                            )
                            ->count()
                        / $workingDays * 100
                    )
                ).'%',

                'placement_status' => $placement->placement_status->label(),

                'opens_on' => self::opensOn($placement)->format('d M Y'),

                'is_open' => self::isOpen($placement),
            ],

            'criteria' => StoreEvaluationRequest::CRITERIA,

            'jobOffers' => StoreEvaluationRequest::JOB_OFFERS,

            'readOnly' => $readOnly,
        ]);
    }
}