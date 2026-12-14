<?php

namespace App\Http\Controllers\Company;

use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\ConfirmPlacementRequest;
use App\Models\Application;
use App\Models\Placement;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlacementController extends Controller
{
    use ResolvesCompany;

    /**
     * COM-07 · Placements: accepted students waiting for confirmation, and
     * interns already placed with the company.
     */
    public function index(Request $request): View
    {
        $company = $this->company($request);

        $awaiting = Application::query()
            ->where('application_status', ApplicationStatus::Accepted)
            ->whereHas('position', fn (Builder $query) => $query->where('company_id', $company->company_id))
            ->whereDoesntHave('placement')
            ->with(['student.user', 'position.branch'])
            ->oldest('applied_date')
            ->get();

        $placements = $company->placements()
            ->with(['student.user', 'application.position', 'branch', 'companySupervisor', 'lecturer'])
            ->get();
        $current = $placements->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active]);

        return view('company.placements.index', [
            'stats' => [
                ['icon' => 'clock', 'label' => 'Awaiting confirmation', 'value' => (string) $awaiting->count(), 'hint' => 'Accepted students'],
                ['icon' => 'users', 'label' => 'Active interns', 'value' => (string) $placements->where('placement_status', PlacementStatus::Active)->count(), 'hint' => $placements->where('placement_status', PlacementStatus::Pending)->count().' awaiting LI admin approval'],
                ['icon' => 'check-circle', 'label' => 'Completed', 'value' => (string) $placements->where('placement_status', PlacementStatus::Completed)->count(), 'hint' => 'Previous sessions'],
            ],
            'awaiting' => $awaiting->map(fn (Application $application): array => [
                'id' => $application->application_id,
                'initials' => $application->student->user->initials(),
                'name' => $application->student->full_name,
                'programme' => $application->student->programme,
                'position' => $application->position->position_title,
                'branch' => $application->position->branch_id,
                'branch_label' => $application->position->branch?->branch_name ?? '—',
                'start' => $application->position->start_date?->toDateString(),
                'end' => $application->position->end_date?->toDateString(),
                'period' => $application->position->start_date && $application->position->end_date
                    ? $application->position->start_date->format('d M').' – '.$application->position->end_date->format('d M Y')
                    : 'To be confirmed',
                'supervisor' => 'Not assigned',
            ])->all(),
            'active' => $current->map(fn (Placement $placement): array => [
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'position' => $placement->application?->position?->position_title ?? 'Intern',
                'branch' => $placement->branch?->branch_name ?? '—',
                'company_supervisor' => $placement->companySupervisor?->full_name ?? 'Not assigned',
                'faculty_supervisor' => $placement->lecturer?->full_name ?? 'Not assigned',
                'status' => $placement->placement_status->label(),
            ])->values()->all(),
            'branches' => $this->branchOptions($company),
            'supervisors' => $this->supervisorOptions($company),
        ]);
    }

    /**
     * Confirm an accepted student: creates the placement (pending), which
     * the LI administrator approves after assigning a faculty supervisor.
     */
    public function confirm(ConfirmPlacementRequest $request, Application $application): RedirectResponse
    {
        $company = $this->company($request);
        abort_unless($application->position->company_id === $company->company_id, 404);

        DB::transaction(function () use ($request, $application, $company): void {
            $placement = Placement::create([
                'student_id' => $application->student_id,
                'company_id' => $company->company_id,
                'branch_id' => $request->validated('branch'),
                'application_id' => $application->application_id,
                'company_sv_id' => $request->validated('supervisor'),
                'start_date' => $request->validated('start_date'),
                'end_date' => $request->validated('end_date'),
                'placement_status' => PlacementStatus::Pending,
            ]);

            $placement->load(['branch', 'companySupervisor']);
            $period = $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y');

            UserNotification::send(
                $application->student->user_id,
                'Placement confirmed by '.$company->shortName(),
                $company->company_name.' confirmed your internship placement. It now waits for approval by the LI administrator.',
                'placement',
                $placement->placement_id,
                [
                    'Company' => $company->company_name,
                    'Branch' => $placement->branch?->branch_name,
                    'Position' => $application->position->position_title,
                    'Internship period' => $period,
                    'Company supervisor' => $placement->companySupervisor?->full_name,
                    'Next step' => 'LI administrator approval',
                ],
                route('student.dashboard'),
            );

            User::query()->where('role', UserRole::Admin)->pluck('user_id')->each(
                fn (int $adminId) => UserNotification::send(
                    $adminId,
                    'Placement awaiting approval',
                    $company->company_name.' confirmed a placement for '.$application->student->full_name.'.',
                    'placement',
                    $placement->placement_id,
                    [
                        'Student' => $application->student->full_name.' ('.$application->student->matric_no.')',
                        'Programme' => $application->student->programme,
                        'Company' => $company->company_name,
                        'Branch' => $placement->branch?->branch_name,
                        'Internship period' => $period,
                        'Faculty supervisor' => 'Not assigned yet',
                    ],
                    route('admin.placements.index'),
                ),
            );
        });

        return redirect()->route('company.placements.index')
            ->with('status', 'Placement confirmed and sent to the LI administrator for approval.');
    }
}
