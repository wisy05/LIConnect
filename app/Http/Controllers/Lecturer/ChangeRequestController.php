<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\LogbookStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\DecideChangeRequestRequest;
use App\Models\ChangeApproval;
use App\Models\PlacementChangeRequest;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChangeRequestController extends Controller
{
    /**
     * Stepper labels after the student, in approval order: CHANGE_APPROVAL.approver_role => label.
     *
     * @var array<string, string>
     */
    private const STEPS = [
        'faculty_supervisor' => 'Faculty supervisor',
        'admin' => 'LI admin',
        'company' => 'New branch',
    ];

    /**
     * LEC-05 · Placement Change Requests (the lecturer is the first approver).
     */
    public function index(Request $request): View
    {
        $approvals = $this->approvals($request)
            ->with([
                'changeRequest.approvals',
                'changeRequest.placement.student.user',
                'changeRequest.placement.company',
                'changeRequest.placement.branch',
                'changeRequest.newCompany',
                'changeRequest.newBranch',
            ])
            ->get()
            ->sortBy([
                fn (ChangeApproval $a, ChangeApproval $b): int => ($a->decision !== RequestStatus::Pending) <=> ($b->decision !== RequestStatus::Pending),
                fn (ChangeApproval $a, ChangeApproval $b): int => $b->changeRequest->request_date <=> $a->changeRequest->request_date,
            ])
            ->values();

        $selected = $approvals->firstWhere('request_id', (int) $request->query('request')) ?? $approvals->first();

        return view('lecturer.change-requests.index', [
            'requests' => $approvals->map(fn (ChangeApproval $approval): array => $this->row($approval))->all(),
            'changeRequest' => $selected ? $this->detail($selected) : null,
        ]);
    }

    public function decide(DecideChangeRequestRequest $request, int $changeRequest): RedirectResponse
    {
        $approval = $this->approvals($request)
            ->where('request_id', $changeRequest)
            ->where('decision', RequestStatus::Pending)
            ->with(['changeRequest.placement.student', 'changeRequest.placement.company', 'changeRequest.placement.branch', 'changeRequest.newCompany', 'changeRequest.newBranch'])
            ->firstOrFail();

        $approved = $request->validated('decision') === 'approve';
        $pcr = $approval->changeRequest;

        DB::transaction(function () use ($request, $approval, $approved, $pcr): void {
            $approval->update([
                'decision' => $approved ? RequestStatus::Approved : RequestStatus::Rejected,
                'remarks' => $request->validated('remarks'),
                'decided_at' => now(),
            ]);

            $student = $pcr->placement->student;

            if (! $approved) {
                $pcr->update(['request_status' => RequestStatus::Rejected]);

                UserNotification::send($student->user_id, 'Placement change '.$pcr->reference().' rejected', 'Your faculty supervisor rejected the placement change request.', 'change_request', $pcr->request_id, [
                    'Request' => $pcr->reference(),
                    'Requested placement' => ($pcr->newCompany?->company_name ?? '—').' – '.($pcr->newBranch?->branch_name ?? '—'),
                    'Decision' => 'Rejected by your faculty supervisor',
                    'Reason' => $request->validated('remarks'),
                ], route('student.placement-changes.index'));

                return;
            }

            $admins = User::query()->where('role', UserRole::Admin)->orderBy('user_id')->pluck('user_id');

            if ($admins->isNotEmpty()) {
                ChangeApproval::create([
                    'request_id' => $pcr->request_id,
                    'user_id' => $admins->first(),
                    'approver_role' => UserRole::Admin->value,
                    'decision' => RequestStatus::Pending,
                ]);
            }

            foreach ($admins as $adminId) {
                UserNotification::send($adminId, 'Placement change '.$pcr->reference().' awaiting approval', $student->full_name.'’s request was approved by the faculty supervisor and needs your decision.', 'change_request', $pcr->request_id, [
                    'Student' => $student->full_name.' ('.$student->matric_no.')',
                    'Current placement' => $pcr->placement->company->company_name.' – '.($pcr->placement->branch?->branch_name ?? '—'),
                    'Requested placement' => ($pcr->newCompany?->company_name ?? '—').' – '.($pcr->newBranch?->branch_name ?? '—'),
                    'Effective date' => $pcr->effective_date?->format('l, d F Y'),
                    'Lecturer remarks' => $request->validated('remarks'),
                ], route('admin.placement-changes.index', ['request' => $pcr->request_id]));
            }

            UserNotification::send($student->user_id, 'Placement change '.$pcr->reference().' approved by your faculty supervisor', 'Your request has been forwarded to the LI administrator.', 'change_request', $pcr->request_id, [
                'Request' => $pcr->reference(),
                'Requested placement' => ($pcr->newCompany?->company_name ?? '—').' – '.($pcr->newBranch?->branch_name ?? '—'),
                'Decision' => 'Approved by your faculty supervisor',
                'Remarks' => $request->validated('remarks'),
                'Next step' => 'LI administrator approval',
            ], route('student.placement-changes.index'));
        });

        return redirect()->route('lecturer.change-requests.index', ['request' => $changeRequest])
            ->with('status', $approved
                ? 'Change request approved and forwarded to the LI administrator.'
                : 'Change request rejected.');
    }

    /**
     * Faculty-supervisor approval steps addressed to the signed-in lecturer.
     *
     * @return Builder<ChangeApproval>
     */
    private function approvals(Request $request): Builder
    {
        return ChangeApproval::query()
            ->where('user_id', $request->user()->user_id)
            ->where('approver_role', UserRole::FacultySupervisor->value);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ChangeApproval $approval): array
    {
        $changeRequest = $approval->changeRequest;
        $placement = $changeRequest->placement;

        return [
            'id' => $changeRequest->request_id,
            'code' => '#'.$changeRequest->reference(),
            'initials' => $placement->student->user->initials(),
            'name' => $placement->student->full_name,
            'programme' => $placement->student->programme,
            'route' => $placement->company->shortName().' '.($placement->branch?->branch_name ?? '').' → '
                .$changeRequest->newCompany?->shortName().' '.($changeRequest->newBranch?->branch_name ?? ''),
            'submitted' => $changeRequest->request_date->format('d M Y'),
            'status' => $approval->decision->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(ChangeApproval $approval): array
    {
        $changeRequest = $approval->changeRequest;
        $placement = $changeRequest->placement;
        $daysLogged = $placement->logbookEntries()->where('entry_status', '!=', LogbookStatus::Draft)->count();

        return $this->row($approval) + [
            'type' => ($changeRequest->change_type === 'branch' ? 'Change of branch' : 'Change of company')
                .($changeRequest->effective_date ? ' · effective '.$changeRequest->effective_date->format('d M Y') : ''),
            'steps' => $this->steps($changeRequest),
            'current' => $placement->company->company_name.' – '.($placement->branch?->branch_name ?? '—'),
            'requested' => ($changeRequest->newCompany?->company_name ?? '—').' – '.($changeRequest->newBranch?->branch_name ?? '—'),
            'document' => $changeRequest->supporting_document ? basename($changeRequest->supporting_document) : '—',
            'days_completed' => $daysLogged.' of 120',
            'justification' => $changeRequest->justification,
            'remarks' => $approval->remarks ?? '—',
        ];
    }

    /**
     * @return list<array{label: string, caption: string, state: string}>
     */
    private function steps(PlacementChangeRequest $changeRequest): array
    {
        $steps = [['label' => 'Student', 'caption' => $changeRequest->request_date->format('d M'), 'state' => 'done']];

        foreach (self::STEPS as $role => $label) {
            $approval = $changeRequest->approvals->firstWhere('approver_role', $role);

            $steps[] = [
                'label' => $label,
                'caption' => match ($approval?->decision) {
                    RequestStatus::Approved => $approval->decided_at?->format('d M') ?? 'Approved',
                    RequestStatus::Rejected => 'Rejected',
                    RequestStatus::Pending => $role === 'faculty_supervisor' ? 'Your action' : 'In review',
                    default => '—',
                },
                'state' => match ($approval?->decision) {
                    RequestStatus::Approved, RequestStatus::Rejected => 'done',
                    RequestStatus::Pending => 'current',
                    default => 'upcoming',
                },
            ];
        }

        return $steps;
    }
}
