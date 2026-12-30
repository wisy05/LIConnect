<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\ClaimStatus;
use App\Enums\PlacementStatus;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Lecturer\StoreVisitRequest;
use App\Models\Placement;
use App\Models\SupervisorVisit;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VisitController extends Controller
{
    use ResolvesLecturer;

    /**
     * LEC-06 · Supervision Visits (+ "Record supervision visit" modal).
     */
    public function index(Request $request): View
    {
        $visits = $this->lecturer($request)->visits()
            ->with(['placement.student.user', 'placement.company', 'placement.branch', 'claim'])
            ->get();

        $scheduled = $visits->where('visit_status', VisitStatus::Scheduled)->sortBy('visit_date');
        $completed = $visits->where('visit_status', VisitStatus::Completed)->sortByDesc('visit_date');
        $claimable = $completed->filter(fn (SupervisorVisit $visit): bool => $visit->isClaimable());
        $upcoming = $scheduled->filter(fn (SupervisorVisit $visit): bool => $visit->visit_date->isFuture());
        $overdue = $scheduled->count() - $upcoming->count();

        return view('lecturer.visits.index', [
            'stats' => [
                ['icon' => 'calendar', 'label' => 'Planned', 'value' => (string) $upcoming->count(), 'hint' => match (true) {
                    $upcoming->isNotEmpty() => 'Next: '.$upcoming->first()->visit_date->format('d M, g:i A').($overdue > 0 ? ' · '.$overdue.' to mark completed' : ''),
                    $overdue > 0 => trans_choice(':count past visit to mark completed|:count past visits to mark completed', $overdue),
                    default => 'Nothing planned',
                }],
                ['icon' => 'check-circle', 'label' => 'Completed', 'value' => (string) $completed->count(), 'hint' => 'This session'],
                ['icon' => 'video', 'label' => 'Online visits', 'value' => (string) $visits->where('visit_mode', VisitMode::Online)->count(), 'hint' => 'Far locations'],
                ['icon' => 'receipt', 'label' => 'Claimable visits', 'value' => (string) $claimable->count(), 'hint' => 'Physical only'],
            ],
            'visits' => $scheduled->concat($completed)->concat($visits->where('visit_status', VisitStatus::Cancelled))
                ->map(fn (SupervisorVisit $visit): array => $this->row($visit))->values()->all(),
            'students' => $this->placements($request)
                ->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Pending])
                ->with(['student', 'company', 'branch'])
                ->orderBy('placement_id')
                ->get()
                ->map(fn (Placement $placement): array => [
                    'id' => $placement->placement_id,
                    'label' => $placement->student->full_name.' – '.$placement->company->shortName().', '.($placement->branch?->branch_name ?? '—'),
                    'location' => $placement->branch?->state ?? $placement->branch?->branch_name ?? '—',
                    'estimate' => ClaimPolicy::estimateFor($placement->branch?->state),
                    'cap' => ClaimPolicy::capForBranch($placement->branch),
                ])->all(),
            'modes' => StoreVisitRequest::MODES,
            'cappingYear' => ClaimPolicy::CAPPING_YEAR,
        ]);
    }

    public function store(StoreVisitRequest $request): RedirectResponse
    {
        $placement = $this->placements($request)
            ->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Pending])
            ->with(['student', 'branch', 'company', 'lecturer'])
            ->findOrFail($request->validated('student'));

        $mode = VisitMode::from($request->validated('mode'));
        $visitAt = Carbon::parse($request->validated('visit_at'));

        DB::transaction(function () use ($request, $placement, $mode, $visitAt): void {
            $visit = SupervisorVisit::create([
                'placement_id' => $placement->placement_id,
                'lecturer_id' => $placement->lecturer_id,
                'visit_date' => $visitAt,
                'visit_mode' => $mode,
                'visit_status' => $visitAt->isPast() ? VisitStatus::Completed : VisitStatus::Scheduled,
                'meeting_link' => $mode === VisitMode::Online ? $request->validated('meeting_link') : null,
                'visit_notes' => $request->validated('notes'),
                'distance_km' => $mode === VisitMode::Physical ? ClaimPolicy::returnDistanceKm($placement->branch?->state) : null,
            ]);

            if ($visit->visit_status === VisitStatus::Scheduled) {
                UserNotification::send(
                    $placement->student->user_id,
                    'Supervision visit scheduled – '.$visitAt->format('d M Y'),
                    $placement->lecturer->full_name.' scheduled '.($mode === VisitMode::Online ? 'an online' : 'a physical').' supervision visit on '.$visitAt->format('l, d F Y').' at '.$visitAt->format('g:i A').'.',
                    'visit',
                    $visit->visit_id,
                    [
                        'Date' => $visitAt->format('l, d F Y'),
                        'Time' => $visitAt->format('g:i A'),
                        'Mode' => $mode->label(),
                        'Meeting link' => $mode === VisitMode::Online ? $visit->meeting_link : null,
                        'Location' => $mode === VisitMode::Physical ? trim(($placement->company?->company_name ?? '').' – '.($placement->branch?->branch_name ?? ''), ' –') : null,
                        'Faculty supervisor' => $placement->lecturer->full_name,
                        'Notes' => $visit->visit_notes,
                    ],
                    route('student.dashboard'),
                );

                if ($placement->companySupervisor) {
                    UserNotification::send(
                        $placement->companySupervisor->user_id,
                        'Lecturer requested an evaluation visit',
                        $placement->lecturer->full_name.' scheduled a '.($mode === VisitMode::Online ? 'online' : 'physical').' visit for '.$placement->student->full_name.' on '.$visitAt->format('l, d F Y').' at '.$visitAt->format('g:i A').'. Please review the proposed date.',
                        'visit_request',
                        $visit->visit_id,
                        [
                            'Intern' => $placement->student->full_name,
                            'Faculty supervisor' => $placement->lecturer->full_name,
                            'Date' => $visitAt->format('l, d F Y'),
                            'Time' => $visitAt->format('g:i A'),
                            'Mode' => $mode->label(),
                            'Notes' => $visit->visit_notes,
                        ],
                        route('supervisor.visits.index'),
                    );
                }
            }
        });

        return redirect()->route('lecturer.visits.index')->with('status', 'Supervision visit saved.');
    }

    /**
     * "Mark as completed": a scheduled visit whose date has passed becomes
     * completed, so a physical visit can then be claimed.
     */
    public function complete(Request $request, int $visit): RedirectResponse
    {
        $supervisorVisit = $this->lecturer($request)->visits()
            ->where('visit_status', VisitStatus::Scheduled)
            ->with('placement.branch')
            ->findOrFail($visit);

        if ($supervisorVisit->visit_date->isFuture()) {
            return back()->with('error', 'This visit is on '.$supervisorVisit->visit_date->format('d M Y, g:i A').'. You can mark it as completed after it has taken place.');
        }

        $supervisorVisit->update([
            'visit_status' => VisitStatus::Completed,
            'distance_km' => $supervisorVisit->visit_mode === VisitMode::Physical
                ? ($supervisorVisit->distance_km ?? ClaimPolicy::returnDistanceKm($supervisorVisit->placement->branch?->state))
                : null,
        ]);

        return back()->with('status', $supervisorVisit->visit_mode === VisitMode::Physical
            ? 'Visit marked as completed. You can now claim it under Expense Claims.'
            : 'Visit marked as completed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(SupervisorVisit $visit): array
    {
        $placement = $visit->placement;
        $claim = $visit->claim?->claim_status === ClaimStatus::Draft ? null : $visit->claim;

        return [
            'id' => $visit->visit_id,
            'can_complete' => $visit->visit_status === VisitStatus::Scheduled && $visit->visit_date->isPast(),
            'can_claim' => $visit->isClaimable(),
            'initials' => $placement->student->user->initials(),
            'name' => $placement->student->full_name,
            'programme' => $placement->student->programme,
            'company' => $placement->company->company_name,
            'location' => $placement->branch?->branch_name ?? '—',
            'date' => $visit->visit_date->format('d M Y'),
            'mode' => $visit->visit_mode->label(),
            'status' => $visit->visit_status->label(),
            'claim' => $claim ? ClaimPolicy::format((float) $claim->claim_amount) : null,
            'claim_status' => $claim?->claim_status->label(),
        ];
    }
}
