<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\EvaluationStatus;
use App\Enums\PlacementStatus;
use App\Enums\RequestStatus;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyBranch;
use App\Models\ExpenseClaim;
use App\Models\Placement;
use App\Models\Student;
use App\Models\SupervisorVisit;
use App\Support\Lookups;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Columns in the "Placement summary by programme" table and its export.
     *
     * @var array<string, string>
     */
    private const SUMMARY_COLUMNS = [
        'programme' => 'Programme',
        'students' => 'Students',
        'placed' => 'Placed',
        'not_placed' => 'Not placed',
        'changes' => 'Changes approved',
        'evaluation' => 'Avg. evaluation',
    ];

    /**
     * Months shown in the "by month" charts (ending with the current month).
     */
    private const CHART_MONTHS = 7;

    /**
     * ADM-10 · Reports & Statistics (filtered by session, programme and state).
     */
    public function index(Request $request): View
    {
        $students = $this->students($request);
        $placements = $this->placements($students);
        $placed = $placements->pluck('student_id')->unique()->count();
        $applications = Application::query()->whereIn('student_id', $students->modelKeys())->get(['application_id', 'applied_date']);
        $visits = SupervisorVisit::query()->whereIn('placement_id', $placements->modelKeys())->where('visit_status', VisitStatus::Completed)->get();
        $claims = ExpenseClaim::query()->whereIn('visit_id', $visits->modelKeys())->whereIn('claim_status', [ClaimStatus::Pending, ClaimStatus::Approved, ClaimStatus::Paid])->get();
        $paid = $claims->where('claim_status', ClaimStatus::Paid);
        $physicalShare = $visits->isEmpty() ? 0 : (int) round($visits->where('visit_mode', VisitMode::Physical)->count() / $visits->count() * 100);

        return view('admin.reports.index', [
            'stats' => [
                ['icon' => 'send', 'label' => 'Applications', 'value' => number_format($applications->count()), 'hint' => number_format($applications->count() / max(1, $students->count()), 1).' per student'],
                ['icon' => 'check-circle', 'label' => 'Placement rate', 'value' => number_format($placed / max(1, $students->count()) * 100, 1).'%', 'hint' => $placed.' of '.$students->count().' students'],
                ['icon' => 'map-pin', 'label' => 'Visits recorded', 'value' => number_format($visits->count()), 'hint' => $physicalShare.'% physical · '.($visits->isEmpty() ? 0 : 100 - $physicalShare).'% online'],
                ['icon' => 'wallet', 'label' => 'Claims paid', 'value' => 'RM '.number_format((float) $paid->sum('claim_amount')), 'hint' => 'Avg RM '.number_format((float) $paid->avg('claim_amount')).' per visit'],
            ],
            'applicationsByMonth' => $this->byMonth($applications, 'applied_date', fn (Collection $rows): int => $rows->count()),
            'claimsByMonth' => $this->byMonth($claims, 'submitted_date', fn (Collection $rows): int => (int) round((float) $rows->sum('claim_amount'))),
            'programmes' => $this->summary($students, $placements),
            'columns' => self::SUMMARY_COLUMNS,
            'sessions' => Lookups::SESSIONS,
            'programmeOptions' => array_combine(Lookups::programmeCodes(), Lookups::programmeCodes()),
            'states' => Lookups::states(),
        ]);
    }

    /**
     * "Export Excel": CSV of the placement summary (opens in Excel), with the same filters.
     */
    public function export(Request $request): StreamedResponse
    {
        $students = $this->students($request);
        $rows = $this->summary($students, $this->placements($students));

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_values(self::SUMMARY_COLUMNS));

            foreach ($rows as $row) {
                fputcsv($output, array_map(fn (string $key): string => (string) $row[$key], array_keys(self::SUMMARY_COLUMNS)));
            }

            fclose($output);
        }, 'placement-summary.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Collection<int, Student>
     */
    private function students(Request $request): Collection
    {
        return Student::query()
            ->inFaculty($request->user()->managedFaculty())
            ->when($request->query('session'), fn (Builder $query, string $session) => $query->where('session', $session))
            ->when($request->query('programme'), fn (Builder $query, string $programme) => $query->where('programme', $programme))
            ->when($request->query('state'), fn (Builder $query, string $state) => $query->whereHas(
                'placements',
                fn (Builder $placements) => $placements->whereIn('branch_id', CompanyBranch::query()->where('state', $state)->pluck('branch_id')),
            ))
            ->get();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Placement>
     */
    private function placements(Collection $students): Collection
    {
        return Placement::query()
            ->whereIn('student_id', $students->modelKeys())
            ->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active, PlacementStatus::Completed])
            ->with(['evaluations', 'changeRequests'])
            ->get();
    }

    /**
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, Placement>  $placements
     * @return list<array<string, string|int>>
     */
    private function summary(Collection $students, Collection $placements): array
    {
        return $students->groupBy('programme')
            ->sortKeys()
            ->map(function (Collection $group, string $programme) use ($placements): array {
                $own = $placements->whereIn('student_id', $group->modelKeys());
                $placed = $own->pluck('student_id')->unique()->count();
                $scores = $own->flatMap->evaluations->where('evaluation_status', EvaluationStatus::Submitted)->pluck('performance_score');

                return [
                    'programme' => $programme ? $programme.' – '.Lookups::programmeName($programme) : '—',
                    'students' => $group->count(),
                    'placed' => $placed,
                    'not_placed' => $group->count() - $placed,
                    'changes' => $own->flatMap->changeRequests->where('request_status', RequestStatus::Approved)->count(),
                    'evaluation' => $scores->isEmpty() ? '—' : number_format((float) $scores->avg(), 1),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Model>  $rows
     * @param  \Closure(Collection<int, Model>): int  $aggregate
     * @return array<string, int>
     */
    private function byMonth(Collection $rows, string $dateColumn, \Closure $aggregate): array
    {
        $months = [];
        $start = CarbonImmutable::today()->startOfMonth()->subMonths(self::CHART_MONTHS - 1);

        for ($month = $start; $month->lte(today()); $month = $month->addMonth()) {
            $months[$month->format('M')] = $aggregate($rows->filter(fn ($row): bool => (bool) $row->{$dateColumn}?->isSameMonth($month)));
        }

        return $months;
    }
}
