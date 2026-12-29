<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\EvaluationStatus;
use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Supervisor\StoreEvaluationRequest;
use App\Models\LogbookEntry;
use App\Models\PerformanceEvaluation;
use App\Models\Placement;
use App\Models\ProgressReport;
use App\Support\EvaluationScore;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    use ResolvesLecturer;

    /**
     * Columns included in the "Export List" CSV.
     *
     * @var array<string, string>
     */
    private const EXPORT_COLUMNS = [
        'name' => 'Student',
        'matric_no' => 'Matric no.',
        'programme' => 'Programme',
        'company' => 'Company',
        'branch' => 'Branch',
        'period' => 'Period',
        'logbook' => 'Logbook',
        'last_report' => 'Last report',
        'status' => 'Status',
    ];

    /**
     * Placement statuses offered in the status filter.
     *
     * @var list<PlacementStatus>
     */
    private const FILTER_STATUSES = [PlacementStatus::Active, PlacementStatus::Completed];

    /**
     * LEC-02 · My Students.
     */
    public function index(Request $request): View
    {
        $placements = $this->supervisedPlacements($request);
        $search = mb_strtolower(trim((string) $request->query('q')));
        $status = PlacementStatus::tryFrom((string) $request->query('status'));

        $filtered = $placements
            ->when($search !== '', fn (Collection $rows) => $rows->filter(fn (Placement $placement): bool => str_contains(
                mb_strtolower($placement->student->full_name.' '.$placement->student->matric_no.' '.$placement->company->company_name),
                $search,
            )))
            ->when($request->query('state'), fn (Collection $rows, string $state) => $rows->filter(fn (Placement $placement): bool => $placement->branch?->state === $state))
            ->when($status, fn (Collection $rows) => $rows->where('placement_status', $status));

        return view('lecturer.students.index', [
            'students' => $filtered->map(fn (Placement $placement): array => $this->row($placement))->values()->all(),
            'states' => $placements->pluck('branch.state')->filter()->unique()->sort()->mapWithKeys(fn (string $state): array => [$state => $state])->all(),
            'statuses' => collect(self::FILTER_STATUSES)->mapWithKeys(fn (PlacementStatus $case): array => [$case->value => $case->label()])->all(),
        ]);
    }

    /**
     * LEC-03 · Student Detail ({student} is the placement id).
     */
    public function show(Request $request, int $student): View
    {
        $placement = $this->placement($request, $student);
        $placement->load(['logbookEntries', 'progressReports', 'visits', 'changeRequests.newCompany', 'changeRequests.newBranch', 'evaluations.scores', 'evaluations.companySupervisor']);

        $entries = $placement->logbookEntries->where('entry_status', '!=', LogbookStatus::Draft);
        $logbook = [
            'total' => max(1, $entries->count()),
            'Verified' => $entries->where('entry_status', LogbookStatus::Verified)->count(),
            'Pending' => $entries->where('entry_status', LogbookStatus::Submitted)->count(),
            'Returned' => $entries->where('entry_status', LogbookStatus::Returned)->count(),
        ];

        $reports = $placement->progressReports->sortBy('report_id')->values();
        $schedule = $placement->reportSchedule();
        $next = $schedule[$reports->count()] ?? null;
        $lastVisit = $placement->visits->where('visit_date', '<=', now())->sortByDesc('visit_date')->first();
        $pendingChange = $placement->changeRequests->firstWhere('request_status', RequestStatus::Pending);
        $supervisor = $placement->companySupervisor;

        return view('lecturer.students.show', ['student' => $this->row($placement) + [
            'email' => $placement->student->user->email,
            'position' => $placement->application?->position?->position_title ?? 'Intern',
            'stats' => [
                ['icon' => 'calendar', 'label' => 'Internship progress', 'value' => 'Week '.$placement->currentWeek(), 'hint' => 'of '.$placement->totalWeeks().' weeks'],
                ['icon' => 'book', 'label' => 'Logbook verified', 'value' => $logbook['Verified'].' / '.$entries->count(), 'hint' => $logbook['Pending'].' pending · '.$logbook['Returned'].' returned'],
                ['icon' => 'file', 'label' => 'Progress reports', 'value' => $reports->where('report_status', ReportStatus::Approved)->count().' / '.count($schedule), 'hint' => $next ? 'Report '.$next['number'].' due '.$next['due']->format('d M') : 'All submitted'],
                ['icon' => 'map-pin', 'label' => 'Visits', 'value' => (string) $placement->visits->where('visit_date', '<=', now())->count(), 'hint' => $lastVisit ? 'Last: '.$lastVisit->visit_date->format('d M').' ('.mb_strtolower($lastVisit->visit_mode->label()).')' : 'No visits yet'],
            ],
            'placement' => [
                'Company' => $placement->company->company_name,
                'Branch' => $placement->branch?->branch_name ?? '—',
                'Address' => $placement->branch?->address ?? $placement->company->address ?? '—',
                'Period' => $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y'),
                'Company supervisor' => $supervisor ? $supervisor->full_name.($supervisor->phone_no ? ' · '.$supervisor->phone_no : '') : 'Not assigned',
                'Pending change request' => $pendingChange
                    ? '#'.$pendingChange->reference().' (to '.trim($pendingChange->newCompany?->shortName().' '.$pendingChange->newBranch?->branch_name).')'
                    : 'None',
            ],
            'logbook_status' => $logbook,
            'logbook_updates' => $this->logbookUpdates($entries),
            'reports' => $this->reportTimeline($reports, $next),
            'evaluation' => $this->evaluation($placement),
            'evaluation_pending' => $placement->end_date->isPast()
                ? 'The internship has ended. Waiting for the company supervisor to submit the evaluation.'
                : 'Company supervisor evaluation will be available after the internship ends.',
        ]]);
    }

    /**
     * The latest company supervisor decisions (verified or returned entries).
     *
     * @param  Collection<int, LogbookEntry>  $entries
     * @return list<array{id: int, title: string, text: string, tone: string, icon: string}>
     */
    private function logbookUpdates(Collection $entries): array
    {
        return $entries
            ->whereIn('entry_status', [LogbookStatus::Verified, LogbookStatus::Returned])
            ->sortByDesc(fn (LogbookEntry $entry) => $entry->verified_at ?? $entry->submitted_at ?? $entry->entry_date)
            ->take(5)
            ->map(fn (LogbookEntry $entry): array => [
                'id' => $entry->entry_id,
                'title' => $entry->entry_date->format('d M Y').' · '.$entry->entry_status->label(),
                'text' => $entry->sv_comment ?: ($entry->entry_status === LogbookStatus::Verified ? 'Verified by the company supervisor' : 'Returned to the student for correction'),
                'tone' => $entry->entry_status === LogbookStatus::Verified ? 'success' : 'danger',
                'icon' => $entry->entry_status === LogbookStatus::Verified ? 'check-circle' : 'repeat',
            ])
            ->values()
            ->all();
    }

    /**
     * The company supervisor's submitted evaluation (drafts stay hidden).
     *
     * @return array{score: int, max: int, grade: string, tone: string, evaluated_by: string, submitted: string, criteria: list<array{label: string, rating: int|null}>, max_rating: int, job_offer: string, strengths: string, improvements: string}|null
     */
    private function evaluation(Placement $placement): ?array
    {
        $evaluation = $placement->evaluations
            ->where('evaluation_status', EvaluationStatus::Submitted)
            ->sortByDesc('evaluation_id')
            ->first();

        if (! $evaluation instanceof PerformanceEvaluation) {
            return null;
        }

        $score = (int) round((float) $evaluation->performance_score);
        $ratings = $evaluation->scores->mapWithKeys(fn ($rating): array => [$rating->criteria_name => (int) round((float) $rating->score)]);

        return [
            'score' => $score,
            'max' => 100,
            'grade' => EvaluationScore::grade($score),
            'tone' => match (true) {
                $score >= 70 => 'success',
                $score >= 50 => 'warning',
                default => 'danger',
            },
            'evaluated_by' => $evaluation->companySupervisor?->full_name ?? $placement->companySupervisor?->full_name ?? '—',
            'submitted' => $evaluation->submitted_date?->format('d M Y') ?? '—',
            'criteria' => collect(StoreEvaluationRequest::CRITERIA)
                ->map(fn (string $label, string $key): array => ['label' => $label, 'rating' => $ratings[$key] ?? null])
                ->values()
                ->all(),
            'max_rating' => EvaluationScore::MAX_RATING,
            'job_offer' => StoreEvaluationRequest::JOB_OFFERS[$evaluation->job_offer] ?? '—',
            'strengths' => $evaluation->strengths ?: '—',
            'improvements' => $evaluation->improvements ?: '—',
        ];
    }

    /**
     * "Export List" on LEC-02: download the supervised students as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->supervisedPlacements($request)->map(fn (Placement $placement): array => $this->row($placement));

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_values(self::EXPORT_COLUMNS));

            foreach ($rows as $student) {
                fputcsv($output, array_map(fn (string $key): string => (string) $student[$key], array_keys(self::EXPORT_COLUMNS)));
            }

            fclose($output);
        }, 'my-students.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Collection<int, Placement>
     */
    private function supervisedPlacements(Request $request): Collection
    {
        return $this->placements($request)
            ->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Pending, PlacementStatus::Completed])
            ->with(['student.user', 'company', 'branch', 'logbookEntries', 'progressReports'])
            ->orderBy('placement_status')
            ->orderBy('placement_id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Placement $placement): array
    {
        $latest = $placement->progressReports->sortByDesc('report_id')->first();
        $logged = $placement->logbookEntries->where('entry_status', '!=', LogbookStatus::Draft)->count();

        return [
            'id' => $placement->placement_id,
            'initials' => $placement->student->user->initials(),
            'name' => $placement->student->full_name,
            'matric_no' => $placement->student->matric_no,
            'programme' => $placement->student->programme,
            'company' => $placement->company->company_name,
            'branch' => $placement->branch?->branch_name ?? '—',
            'state' => $placement->branch?->state,
            'period' => $placement->start_date->format('M y').' – '.$placement->end_date->format('M y'),
            'logbook' => $logged.'/120',
            'last_report' => $latest ? $this->reportLabel($latest) : '—',
            'status' => $placement->placement_status->label(),
        ];
    }

    private function reportLabel(ProgressReport $report): string
    {
        $name = str($report->report_title)->after('Progress ')->toString();

        return match ($report->report_status) {
            ReportStatus::Approved => $name.' ✓',
            ReportStatus::Submitted => $name.' – new',
            ReportStatus::Returned => $name.' – returned',
        };
    }

    /**
     * Reviewed reports (newest first) followed by the next one due.
     *
     * @param  \Illuminate\Support\Collection<int, ProgressReport>  $reports
     * @param  array{number: int, title: string, due: CarbonInterface}|null  $next
     * @return list<array<string, string>>
     */
    private function reportTimeline(\Illuminate\Support\Collection $reports, ?array $next): array
    {
        $items = $reports->sortByDesc('report_id')->map(fn (ProgressReport $report): array => [
            'title' => $report->report_title,
            'text' => $report->report_status->label().($report->lecturer_feedback ? ' – “'.str($report->lecturer_feedback)->limit(40).'”' : ''),
            'meta' => $report->submitted_date->format('d M'),
            'state' => $report->report_status === ReportStatus::Submitted ? 'current' : 'done',
        ])->values()->all();

        if ($next) {
            $items[] = ['title' => $next['title'], 'text' => 'Not submitted yet', 'meta' => 'Due '.$next['due']->format('d M'), 'state' => 'upcoming'];
        }

        return $items;
    }
}
