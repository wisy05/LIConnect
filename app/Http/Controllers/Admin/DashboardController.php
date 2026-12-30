<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\EvaluationStatus;
use App\Enums\PlacementStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\ExpenseClaim;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Models\Student;
use App\Models\UserNotification;
use App\Support\AcademicSession;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * States shown as their own bar; the rest are grouped as "Others".
     *
     * @var array<string, string>
     */
    private const STATE_BARS = [
        'Kuala Lumpur' => 'KL',
        'Selangor' => 'Selangor',
        'Johor' => 'Johor',
        'Penang' => 'Penang',
        'Melaka' => 'Melaka',
        'Kelantan' => 'Kelantan',
        'Sabah' => 'Sabah',
    ];

    /**
     * Icon and tone of each notification type in "Recent activity".
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const ACTIVITY_STYLES = [
        'change_request' => ['repeat', 'warning'],
        'company_request' => ['building', 'primary'],
        'claim' => ['receipt', 'primary'],
        'placement' => ['check-circle', 'success'],
    ];

    /**
     * ADM-01 · LI Coordination Overview.
     */
    public function __invoke(Request $request): View
    {
        $faculty = $request->user()->managedFaculty();
        $totalStudents = Student::query()->inFaculty($faculty)->count();
        $placements = Placement::query()
            ->inFaculty($faculty)
            ->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active, PlacementStatus::Completed])
            ->with(['branch', 'evaluations'])
            ->get();
        $placed = $placements->pluck('student_id')->unique()->count();

        $pendingPlacements = $placements->where('placement_status', PlacementStatus::Pending)->count();
        $pendingChanges = ChangeApproval::query()
            ->where('approver_role', UserRole::Admin->value)
            ->where('decision', RequestStatus::Pending)
            ->whereHas('changeRequest', fn (Builder $changeRequest) => $changeRequest->inFaculty($faculty))
            ->count();
        $pendingCompanyRequests = CompanyRequest::query()->inFaculty($faculty)->where('request_status', RequestStatus::Pending)->count();
        $pendingClaims = ExpenseClaim::query()->inFaculty($faculty)->where('claim_status', ClaimStatus::Pending)->get();
        $withoutSupervisor = $placements->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active])->whereNull('lecturer_id')->count();

        $byState = array_fill_keys(array_values(self::STATE_BARS), 0) + ['Others' => 0];
        foreach ($placements as $placement) {
            $byState[self::STATE_BARS[$placement->branch?->state] ?? 'Others']++;
        }

        $session = AcademicSession::current();
        $lecturers = FacultySupervisor::query()->inFaculty($faculty)->withCount('currentPlacements')->get();
        $interns = InternController::inSession(Placement::query()->inFaculty($faculty), $session)->get(['student_id', 'placement_status']);

        return view('admin.dashboard.index', [
            'session' => $session->label(),
            'lists' => [
                [
                    'icon' => 'shield',
                    'label' => 'Faculty supervisors (SVF)',
                    'value' => number_format($lecturers->count()),
                    'hint' => $lecturers->where('current_placements_count', '>', 0)->count().' supervising · '.$lecturers->whereNull('assigned_state')->count().' without a state',
                    'href' => route('admin.supervisors.index'),
                    'action' => 'View supervisors',
                ],
                [
                    'icon' => 'briefcase',
                    'label' => 'Students interning · Session '.$session->label(),
                    'value' => number_format($interns->pluck('student_id')->unique()->count()),
                    'hint' => $interns->where('placement_status', PlacementStatus::Active)->count().' ongoing · '.$interns->where('placement_status', PlacementStatus::Completed)->count().' completed · '.$pendingPlacements.' awaiting approval',
                    'href' => route('admin.interns.index'),
                    'action' => 'View interns',
                ],
            ],
            'stats' => [
                ['icon' => 'building', 'label' => 'Registered companies', 'value' => number_format(Company::query()->where('approval_status', '!=', 'pending')->count()), 'hint' => trans_choice(':count new company request|:count new company requests', $pendingCompanyRequests)],
                ['icon' => 'clipboard', 'label' => 'Pending approvals', 'value' => (string) ($pendingPlacements + $pendingChanges), 'hint' => 'Placements & changes'],
                ['icon' => 'receipt', 'label' => 'Claims to review', 'value' => 'RM '.number_format((float) $pendingClaims->sum('claim_amount')), 'hint' => trans_choice(':count claim|:count claims', $pendingClaims->count())],
            ],
            'placementsByState' => $byState,
            'approvals' => [
                ['icon' => 'check-circle', 'title' => 'Placement approvals', 'text' => 'Confirmed by companies', 'count' => $pendingPlacements, 'tone' => 'warning', 'route' => 'admin.placements.index'],
                ['icon' => 'repeat', 'title' => 'Placement change requests', 'text' => 'Approved by lecturers', 'count' => $pendingChanges, 'tone' => 'warning', 'route' => 'admin.placement-changes.index'],
                ['icon' => 'building', 'title' => 'New company requests', 'text' => 'From students', 'count' => $pendingCompanyRequests, 'tone' => 'warning', 'route' => 'admin.companies.index', 'params' => ['tab' => 'requests']],
                ['icon' => 'receipt', 'title' => 'Expense claims', 'text' => 'From lecturers', 'count' => $pendingClaims->count(), 'tone' => 'warning', 'route' => 'admin.claims.index'],
                ['icon' => 'shield', 'title' => 'Students without supervisor', 'text' => 'Assign faculty supervisor', 'count' => $withoutSupervisor, 'tone' => $withoutSupervisor > 0 ? 'danger' : 'success', 'route' => 'admin.assignments.index'],
            ],
            'activity' => UserNotification::query()
                ->where('user_id', $request->user()->user_id)
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn (UserNotification $notification): array => [
                    'icon' => self::ACTIVITY_STYLES[$notification->notif_type][0] ?? 'bell',
                    'tone' => self::ACTIVITY_STYLES[$notification->notif_type][1] ?? 'primary',
                    'title' => $notification->title,
                    'text' => $notification->message,
                    'time' => $notification->created_at->diffForHumans(short: true, parts: 1),
                ])->all(),
            'status' => [
                ['label' => 'Placed', 'value' => $placed, 'tone' => 'success'],
                ['label' => 'Faculty supervisor assigned', 'value' => $placements->whereNotNull('lecturer_id')->pluck('student_id')->unique()->count(), 'tone' => 'primary'],
                ['label' => 'Final evaluation submitted', 'value' => $placements->filter(fn (Placement $placement): bool => $placement->evaluations->contains('evaluation_status', EvaluationStatus::Submitted))->count(), 'tone' => 'warning'],
            ],
            'totalStudents' => max(1, $totalStudents),
        ]);
    }
}
