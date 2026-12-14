<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlacementController extends Controller
{
    /**
     * How many recently approved placements are listed under the queue.
     */
    private const RECENT_LIMIT = 10;

    /**
     * ADM-06 · Placement Approvals.
     */
    public function index(Request $request): View
    {
        $faculty = $request->user()->managedFaculty();
        $counts = Placement::query()->inFaculty($faculty)->selectRaw('placement_status, COUNT(*) as total')->groupBy('placement_status')->pluck('total', 'placement_status');
        $relations = ['student.user', 'company', 'branch', 'companySupervisor', 'lecturer'];

        $pending = Placement::query()->inFaculty($faculty)->where('placement_status', PlacementStatus::Pending)->with($relations)->orderBy('placement_id')->get();
        $approved = Placement::query()
            ->inFaculty($faculty)
            ->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Completed])
            ->with($relations)
            ->orderByDesc('placement_id')
            ->limit(self::RECENT_LIMIT)
            ->get();

        return view('admin.placements.index', [
            'stats' => [
                ['icon' => 'clock', 'label' => 'Awaiting approval', 'value' => (string) ($counts[PlacementStatus::Pending->value] ?? 0), 'hint' => 'Confirmed by company'],
                ['icon' => 'check-circle', 'label' => 'Approved', 'value' => (string) (($counts[PlacementStatus::Active->value] ?? 0) + ($counts[PlacementStatus::Completed->value] ?? 0)), 'hint' => 'This session'],
                ['icon' => 'x', 'label' => 'Rejected', 'value' => (string) ($counts[PlacementStatus::Rejected->value] ?? 0), 'hint' => 'Invalid / duplicate'],
            ],
            'placements' => $pending->concat($approved)->map(fn (Placement $placement): array => [
                'id' => $placement->placement_id,
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'programme' => $placement->student->programme,
                'company' => $placement->company->shortName(),
                'branch' => $placement->branch?->branch_name ?? '—',
                'period' => $placement->start_date->format('d M y').' – '.$placement->end_date->format('d M y'),
                'company_supervisor' => $placement->companySupervisor?->full_name ?? '—',
                'faculty_supervisor' => $placement->lecturer?->full_name,
                'status' => $placement->placement_status === PlacementStatus::Pending ? 'Pending' : 'Approved',
            ])->all(),
        ]);
    }

    /**
     * A placement can only be approved once a faculty supervisor is assigned.
     */
    public function approve(Request $request, Placement $placement): RedirectResponse
    {
        abort_unless($placement->placement_status === PlacementStatus::Pending && $request->user()->managesFaculty($placement->student->faculty), 404);

        if ($placement->lecturer_id === null) {
            return back()->withErrors(['placement' => 'Assign a faculty supervisor to '.$placement->student->full_name.' before approving the placement.']);
        }

        DB::transaction(fn () => $this->markApproved($placement));

        return back()->with('status', 'Placement approved for '.$placement->student->full_name.'.');
    }

    /**
     * "Approve Selected": approves every pending placement that is ready.
     */
    public function approveMany(Request $request): RedirectResponse
    {
        $ready = Placement::query()
            ->inFaculty($request->user()->managedFaculty())
            ->where('placement_status', PlacementStatus::Pending)
            ->whereNotNull('lecturer_id')
            ->with(['student', 'company', 'lecturer'])
            ->get();

        DB::transaction(fn () => $ready->each(fn (Placement $placement) => $this->markApproved($placement)));

        return back()->with('status', trans_choice(':count placement approved.|:count placements approved.', $ready->count()));
    }

    public function reject(Request $request, Placement $placement): RedirectResponse
    {
        abort_unless($placement->placement_status === PlacementStatus::Pending && $request->user()->managesFaculty($placement->student->faculty), 404);

        DB::transaction(function () use ($placement): void {
            $placement->update(['placement_status' => PlacementStatus::Rejected]);

            UserNotification::send($placement->student->user_id, 'Placement not approved', 'The LI administrator did not approve your placement at '.$placement->company->company_name.'. Please contact the LI office.', 'placement', $placement->placement_id, [
                'Company' => $placement->company->company_name,
                'Branch' => $placement->branch?->branch_name,
                'Internship period' => $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y'),
                'Decision' => 'Not approved',
            ], route('student.dashboard'));
        });

        return back()->with('status', 'Placement rejected.');
    }

    private function markApproved(Placement $placement): void
    {
        $placement->update(['placement_status' => PlacementStatus::Active]);

        $details = [
            'Student' => $placement->student->full_name.' ('.$placement->student->matric_no.')',
            'Company' => $placement->company->company_name,
            'Branch' => $placement->branch?->branch_name,
            'Start date' => $placement->start_date->format('l, d F Y'),
            'End date' => $placement->end_date->format('l, d F Y'),
            'Company supervisor' => $placement->companySupervisor?->full_name,
            'Faculty supervisor' => $placement->lecturer?->full_name,
        ];

        UserNotification::send($placement->student->user_id, 'Placement approved', 'Your internship at '.$placement->company->company_name.' is approved. It starts on '.$placement->start_date->format('d M Y').'.', 'placement', $placement->placement_id, $details, route('student.dashboard'));

        if ($placement->company->user_id) {
            UserNotification::send($placement->company->user_id, 'Placement approved: '.$placement->student->full_name, 'The LI administrator approved this placement.', 'placement', $placement->placement_id, $details, route('company.placements.index'));
        }

        if ($placement->lecturer) {
            UserNotification::send($placement->lecturer->user_id, 'Placement approved: '.$placement->student->full_name, 'A student you supervise has an approved placement.', 'placement', $placement->placement_id, $details, route('lecturer.students.show', $placement->placement_id));
        }
    }
}
