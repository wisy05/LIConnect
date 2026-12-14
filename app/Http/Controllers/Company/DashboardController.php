<?php

namespace App\Http\Controllers\Company;

use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ChangeApproval;
use App\Models\InternshipPosition;
use App\Models\Placement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesCompany;

    /**
     * COM-01 · Company Dashboard.
     */
    public function __invoke(Request $request): View
    {
        $company = $this->company($request);

        $openPositions = $company->positions()->acceptingApplications()->withCount('applications')->get();
        $closingSoon = $openPositions->filter(fn (InternshipPosition $position): bool => $position->application_deadline?->between(today(), today()->addDays(7)) ?? false);
        $applications = Application::query()
            ->whereHas('position', fn ($query) => $query->where('company_id', $company->company_id))
            ->with(['student.user', 'position'])
            ->latest('applied_date')
            ->get();
        $awaitingReview = $applications->where('application_status', ApplicationStatus::Pending);
        $awaitingPlacement = $applications->where('application_status', ApplicationStatus::Accepted)
            ->filter(fn (Application $application): bool => ! Placement::query()->where('application_id', $application->application_id)->exists());
        $interns = $company->placements()->where('placement_status', PlacementStatus::Active)->with(['branch', 'student'])->get();
        $transfers = ChangeApproval::query()
            ->where('user_id', $request->user()->user_id)
            ->where('approver_role', UserRole::Company->value)
            ->where('decision', RequestStatus::Pending)
            ->with(['changeRequest.placement.student', 'changeRequest.placement.branch', 'changeRequest.newBranch'])
            ->get();

        $tones = ['primary', 'accent', 'success', 'warning'];

        return view('company.dashboard.index', [
            'greeting' => $company->shortName(),
            'stats' => [
                ['icon' => 'briefcase', 'label' => 'Open positions', 'value' => (string) $openPositions->count(), 'hint' => $closingSoon->count().' closing this week'],
                ['icon' => 'users', 'label' => 'New applications', 'value' => (string) $applications->count(), 'hint' => $awaitingReview->count().' awaiting review'],
                ['icon' => 'check-circle', 'label' => 'Active interns', 'value' => (string) $interns->count(), 'hint' => 'Across '.trans_choice(':count branch|:count branches', $interns->pluck('branch_id')->unique()->count())],
                ['icon' => 'repeat', 'label' => 'Transfer requests', 'value' => (string) $transfers->count(), 'hint' => $transfers->isEmpty() ? 'Nothing to confirm' : 'Needs confirmation'],
            ],
            'applications' => $applications->take(4)->map(fn (Application $application): array => $this->applicationRow($application))->all(),
            'branches' => $interns->groupBy(fn (Placement $placement): string => $placement->branch?->branch_name ?? 'Unassigned')
                ->map(fn ($group, string $label): array => ['label' => $label, 'count' => $group->count()])
                ->values()
                ->map(fn (array $branch, int $index): array => $branch + ['tone' => $tones[$index % count($tones)]])
                ->all(),
            'actions' => [
                ...$transfers->map(fn (ChangeApproval $approval): array => [
                    'icon' => 'repeat',
                    'tone' => 'warning',
                    'title' => 'Confirm transfer – '.$approval->changeRequest->placement->student->full_name,
                    'text' => ($approval->changeRequest->placement->branch?->branch_name ?? '—').' → '.($approval->changeRequest->newBranch?->branch_name ?? '—'),
                ])->all(),
                ...$closingSoon->map(fn (InternshipPosition $position): array => [
                    'icon' => 'clock',
                    'tone' => 'primary',
                    'title' => $position->position_title.' closes '.$position->application_deadline->diffForHumans(),
                    'text' => trans_choice(':count applicant so far|:count applicants so far', $position->applications_count),
                ])->all(),
                ...($awaitingPlacement->isNotEmpty() ? [[
                    'icon' => 'users',
                    'tone' => 'primary',
                    'title' => 'Confirm placement for '.trans_choice(':count accepted student|:count accepted students', $awaitingPlacement->count()),
                    'text' => 'Assign branch, dates and a company supervisor',
                ]] : []),
            ],
        ]);
    }
}
