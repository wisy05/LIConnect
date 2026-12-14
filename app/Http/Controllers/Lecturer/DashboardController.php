<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\ClaimStatus;
use App\Enums\PlacementStatus;
use App\Enums\ReportStatus;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Models\ExpenseClaim;
use App\Models\Placement;
use App\Models\ProgressReport;
use App\Models\SupervisorVisit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesLecturer;

    /**
     * LEC-01 · Dashboard.
     */
    public function __invoke(Request $request): View
    {
        $lecturer = $this->lecturer($request);
        $placements = $this->placements($request)->with(['student.user', 'company', 'branch', 'logbookEntries'])->get();
        $current = $placements->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Pending]);

        $pendingReports = ProgressReport::query()
            ->whereIn('placement_id', $placements->pluck('placement_id'))
            ->where('report_status', ReportStatus::Submitted)
            ->get();
        $visits = $lecturer->visits()->with(['placement.student', 'placement.company', 'placement.branch'])->get();
        $thisMonth = $visits->filter(fn (SupervisorVisit $visit): bool => $visit->visit_date->isSameMonth(today()));
        $claims = ExpenseClaim::query()->whereIn('visit_id', $visits->pluck('visit_id'))->get();
        $active = $claims->whereIn('claim_status', [ClaimStatus::Pending, ClaimStatus::Approved, ClaimStatus::Paid]);
        $pendingClaims = $claims->where('claim_status', ClaimStatus::Pending);

        return view('lecturer.dashboard.index', [
            'lecturer' => ['first_name' => str($lecturer->full_name)->words(2, '')->toString()],
            'summary' => 'You supervise '.trans_choice(':count student|:count students', $current->count()).' across '
                .trans_choice(':count company|:count companies', $current->pluck('company_id')->unique()->count()).' this session.',
            'stats' => [
                ['icon' => 'users', 'label' => 'Assigned students', 'value' => (string) $current->count(), 'hint' => $current->pluck('company_id')->unique()->count().' companies · '.$current->pluck('branch.state')->filter()->unique()->count().' states'],
                ['icon' => 'file', 'label' => 'Reports to review', 'value' => (string) $pendingReports->count(), 'hint' => $pendingReports->isNotEmpty() ? 'Oldest: '.$pendingReports->min('submitted_date')->diffForHumans() : 'All reviewed'],
                ['icon' => 'map-pin', 'label' => 'Visits this month', 'value' => (string) $thisMonth->count(), 'hint' => $thisMonth->where('visit_mode', VisitMode::Physical)->count().' physical · '.$thisMonth->where('visit_mode', VisitMode::Online)->count().' online'],
                ['icon' => 'receipt', 'label' => 'Claims pending', 'value' => 'RM '.number_format((float) $pendingClaims->sum('claim_amount')), 'hint' => trans_choice(':count claim awaiting approval|:count claims awaiting approval', $pendingClaims->count())],
            ],
            'students' => $current->take(5)->map(fn (Placement $placement): array => [
                'id' => $placement->placement_id,
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'programme' => $placement->student->programme,
                'location' => $this->location($placement),
                'logbook' => $this->logbookProgress($placement).'%',
                'status' => $placement->placement_status->label(),
            ])->values()->all(),
            'visits' => $visits->where('visit_status', VisitStatus::Scheduled)->filter(fn (SupervisorVisit $visit): bool => $visit->visit_date->isFuture())->sortBy('visit_date')->take(3)
                ->map(fn (SupervisorVisit $visit): array => [
                    'icon' => $visit->visit_mode === VisitMode::Online ? 'video' : 'map-pin',
                    'title' => $visit->placement->student->full_name.' – '.mb_strtolower($visit->visit_mode->label()).' visit',
                    'text' => $this->location($visit->placement).' · '.$visit->visit_date->format('d M, g:i A'),
                    'mode' => $visit->visit_mode->label(),
                ])->values()->all(),
            'claims' => [
                'year' => (int) today()->format('Y'),
                'claimed' => (float) $active->sum('claim_amount'),
                'paid' => (float) $active->where('claim_status', ClaimStatus::Paid)->sum('claim_amount'),
                'pending' => (float) $active->whereIn('claim_status', [ClaimStatus::Pending, ClaimStatus::Approved])->sum('claim_amount'),
            ],
        ]);
    }
}
