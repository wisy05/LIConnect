<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\VisitMode;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Models\SupervisorVisit;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class VisitController extends Controller
{
    use ResolvesSupervisor;

    public function index(Request $request): View
    {
        $visits = SupervisorVisit::query()
            ->whereHas('placement', fn ($query) => $query->where('company_sv_id', $this->supervisor($request)->company_sv_id))
            ->with(['placement.student.user', 'placement.company', 'placement.branch', 'lecturer'])
            ->orderByDesc('visit_date')
            ->get();

        return view('supervisor.visits.index', [
            'visits' => $visits->map(fn (SupervisorVisit $visit): array => [
                'id' => $visit->visit_id,
                'student' => $visit->placement->student->full_name,
                'initials' => $visit->placement->student->user->initials(),
                'company' => $visit->placement->company->company_name,
                'lecturer' => $visit->lecturer->full_name,
                'date' => $visit->visit_date->format('d M Y'),
                'time' => $visit->visit_date->format('g:i A'),
                'mode' => $visit->visit_mode->label(),
                'notes' => $visit->visit_notes,
                'meeting_link' => $visit->meeting_link,
                'response' => $visit->company_response ?? 'pending',
                'response_reason' => $visit->company_response_reason,
                'proposed_date' => $visit->proposed_visit_date?->format('d M Y'),
                'proposed_time' => $visit->proposed_visit_date?->format('g:i A'),
                'responded_at' => $visit->company_responded_at?->format('d M Y, g:i A'),
                'can_respond' => ($visit->company_response ?? 'pending') === 'pending',
            ])->all(),
        ]);
    }

    public function respond(Request $request, int $visit): RedirectResponse
    {
        $supervisorVisit = SupervisorVisit::query()
            ->whereHas('placement', fn ($query) => $query->where('company_sv_id', $this->supervisor($request)->company_sv_id))
            ->with(['placement.student', 'placement.companySupervisor', 'lecturer'])
            ->findOrFail($visit);

        abort_unless(($supervisorVisit->company_response ?? 'pending') === 'pending', 409, 'This visit request has already received a response.');

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'propose'])],
            'proposed_visit_date' => ['required_if:decision,propose', 'nullable', 'date', 'after:now'],
            'reason' => ['required_if:decision,propose', 'nullable', 'string', 'max:2000'],
        ]);

        $accepted = $validated['decision'] === 'accept';
        $proposedDate = $accepted ? null : Carbon::parse($validated['proposed_visit_date']);

        $supervisorVisit->update([
            'company_response' => $accepted ? 'accepted' : 'alternative_proposed',
            'proposed_visit_date' => $proposedDate,
            'company_response_reason' => $accepted ? null : $validated['reason'],
            'company_responded_at' => now(),
        ]);

        UserNotification::send(
            $supervisorVisit->lecturer->user_id,
            $accepted
                ? 'Company accepted the supervision visit'
                : 'Company proposed another supervision visit date',
            $accepted
                ? $this->supervisor($request)->full_name.' accepted the visit scheduled for '.$supervisorVisit->visit_date->format('d M Y, g:i A').'.'
                : $this->supervisor($request)->full_name.' proposed '.$proposedDate->format('d M Y, g:i A').'. Reason: '.$validated['reason'],
            'visit_response',
            $supervisorVisit->visit_id,
            [
                'Student' => $supervisorVisit->placement->student->full_name,
                'Original date' => $supervisorVisit->visit_date->format('d M Y, g:i A'),
                'Company response' => $accepted ? 'Accepted' : 'Alternative proposed',
                'Alternative date' => $proposedDate?->format('d M Y, g:i A'),
                'Reason' => $accepted ? null : $validated['reason'],
            ],
            route('lecturer.visits.index'),
        );

        return redirect()->route('supervisor.visits.index')->with(
            'status',
            $accepted ? 'Visit date accepted.' : 'Alternative visit date submitted to the faculty supervisor.'
        );
    }
}
