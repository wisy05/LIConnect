<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LogbookStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecidePlacementChangeRequest;
use App\Models\ChangeApproval;
use App\Models\PlacementChangeRequest;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlacementChangeController extends Controller
{
    /**
     * Tab => label (counts are appended).
     *
     * @var array<string, string>
     */
    private const STAGES = [
        'admin' => 'Awaiting admin',
        'company' => 'Awaiting company',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
    ];

    /**
     * Approval steps after the student: CHANGE_APPROVAL.approver_role => label.
     *
     * @var array<string, string>
     */
    private const STEPS = [
        'faculty_supervisor' => 'Lecturer',
        'admin' => 'LI admin',
        'company' => 'New company',
    ];

    /**
     * ADM-07 · Placement Changes (Student → Lecturer → Admin → New company).
     */
    public function index(Request $request): View
    {
        $stage = array_key_exists((string) $request->query('stage'), self::STAGES) ? $request->query('stage') : 'admin';

        $faculty = $request->user()->managedFaculty();
        $requests = $this->stage($stage, $faculty)
            ->with(['approvals.approver', 'placement.student.user', 'placement.company', 'placement.branch', 'newCompany', 'newBranch'])
            ->orderByDesc('request_date')
            ->get();

        $selected = $requests->firstWhere('request_id', (int) $request->query('request')) ?? $requests->first();

        return view('admin.placement-changes.index', [
            'requests' => $requests->map(fn (PlacementChangeRequest $changeRequest): array => $this->row($changeRequest))->all(),
            'changeRequest' => $selected ? $this->detail($selected) : null,
            'tabs' => collect(self::STAGES)->mapWithKeys(fn (string $label, string $key): array => [$key => $label.' ('.$this->stage($key, $faculty)->count().')'])->all(),
        ]);
    }

    public function decide(DecidePlacementChangeRequest $request, PlacementChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($request->user()->managesFaculty($changeRequest->placement->student->faculty), 404);

        $approval = $changeRequest->approvals()
            ->where('approver_role', UserRole::Admin->value)
            ->where('decision', RequestStatus::Pending)
            ->firstOrFail();

        $approved = $request->validated('decision') === 'approve';
        $changeRequest->load(['placement.student', 'placement.lecturer', 'newCompany', 'newBranch']);
        $student = $changeRequest->placement->student;

        if ($approved && ! $changeRequest->newCompany?->user_id) {
            return back()->withErrors(['remarks' => 'The new company has no HR account to confirm the transfer. Register its HR contact first.']);
        }

        DB::transaction(function () use ($request, $changeRequest, $approval, $approved, $student): void {
            $approval->update([
                'user_id' => $request->user()->user_id,
                'decision' => $approved ? RequestStatus::Approved : RequestStatus::Rejected,
                'remarks' => $request->validated('remarks'),
                'decided_at' => now(),
            ]);

            if ($approved) {
                ChangeApproval::create([
                    'request_id' => $changeRequest->request_id,
                    'user_id' => $changeRequest->newCompany->user_id,
                    'approver_role' => UserRole::Company->value,
                    'decision' => RequestStatus::Pending,
                ]);

                $placement = $changeRequest->placement;

                UserNotification::send($changeRequest->newCompany->user_id, 'Transfer request '.$changeRequest->reference(), $student->full_name.' asks to move to your '.$changeRequest->newBranch?->branch_name.' branch. Please confirm the transfer and the reporting date.', 'change_request', $changeRequest->request_id, [
                    'Student' => $student->full_name.' ('.$student->matric_no.')',
                    'Programme' => $student->programme,
                    'Current placement' => $placement->company->company_name.' – '.($placement->branch?->branch_name ?? '—'),
                    'Requested branch' => $changeRequest->newBranch?->branch_name,
                    'Effective date' => $changeRequest->effective_date?->format('l, d F Y'),
                    'Justification' => $changeRequest->justification,
                    'Admin remarks' => $request->validated('remarks'),
                ], route('company.transfers.index', ['transfer' => $changeRequest->request_id]));
                UserNotification::send($student->user_id, 'Placement change '.$changeRequest->reference().' approved by the LI administrator', 'Your request now waits for confirmation from '.$changeRequest->newCompany->company_name.'.', 'change_request', $changeRequest->request_id, [
                    'Request' => $changeRequest->reference(),
                    'Requested placement' => $changeRequest->newCompany->company_name.' – '.($changeRequest->newBranch?->branch_name ?? '—'),
                    'Decision' => 'Approved by the LI administrator',
                    'Remarks' => $request->validated('remarks'),
                    'Next step' => 'Confirmation by the new company',
                ], route('student.placement-changes.index'));

                return;
            }

            $changeRequest->update(['request_status' => RequestStatus::Rejected]);

            foreach (array_filter([$student->user_id, $changeRequest->placement->lecturer?->user_id]) as $userId) {
                UserNotification::send($userId, 'Placement change '.$changeRequest->reference().' rejected by the LI administrator', 'The LI administrator rejected the placement change request.', 'change_request', $changeRequest->request_id, [
                    'Request' => $changeRequest->reference(),
                    'Student' => $student->full_name,
                    'Requested placement' => ($changeRequest->newCompany?->company_name ?? '—').' – '.($changeRequest->newBranch?->branch_name ?? '—'),
                    'Decision' => 'Rejected',
                    'Reason' => $request->validated('remarks'),
                ], $userId === $student->user_id ? route('student.placement-changes.index') : route('lecturer.change-requests.index', ['request' => $changeRequest->request_id]));
            }
        });

        return redirect()->route('admin.placement-changes.index')
            ->with('status', $approved
                ? 'Change request approved and forwarded to the new company.'
                : 'Change request rejected.');
    }

    /**
     * @return Builder<PlacementChangeRequest>
     */
    private function stage(string $stage, ?string $faculty): Builder
    {
        $withAdminStep = fn (Builder $query, ?RequestStatus $decision = null) => $query->whereHas('approvals', fn (Builder $approvals) => $approvals
            ->where('approver_role', UserRole::Admin->value)
            ->when($decision, fn (Builder $approvals) => $approvals->where('decision', $decision)));
        $query = PlacementChangeRequest::query()->inFaculty($faculty);

        return match ($stage) {
            'admin' => $withAdminStep($query, RequestStatus::Pending),
            'company' => $withAdminStep($query->where('request_status', RequestStatus::Pending), RequestStatus::Approved),
            'completed' => $query->where('request_status', RequestStatus::Approved),
            'rejected' => $withAdminStep($query->where('request_status', RequestStatus::Rejected)),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function row(PlacementChangeRequest $changeRequest): array
    {
        $placement = $changeRequest->placement;
        $adminStep = $changeRequest->approvals->firstWhere('approver_role', UserRole::Admin->value);

        return [
            'id' => $changeRequest->request_id,
            'code' => '#'.$changeRequest->reference(),
            'initials' => $placement->student->user->initials(),
            'name' => $placement->student->full_name,
            'route' => $placement->company->shortName().' '.($placement->branch?->branch_name ?? '').' → '
                .$changeRequest->newCompany?->shortName().' '.($changeRequest->newBranch?->branch_name ?? ''),
            'status' => match (true) {
                $changeRequest->request_status !== RequestStatus::Pending => $changeRequest->request_status->label(),
                $adminStep?->decision === RequestStatus::Approved => 'Awaiting company',
                default => 'Pending',
            },
            'can_decide' => $adminStep?->decision === RequestStatus::Pending,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(PlacementChangeRequest $changeRequest): array
    {
        $placement = $changeRequest->placement;
        $lecturerStep = $changeRequest->approvals->firstWhere('approver_role', UserRole::FacultySupervisor->value);
        $adminStep = $changeRequest->approvals->firstWhere('approver_role', UserRole::Admin->value);

        return $this->row($changeRequest) + [
            'type' => ($changeRequest->change_type === 'branch' ? 'Change of branch' : 'Change of company')
                .($changeRequest->effective_date ? ' · effective '.$changeRequest->effective_date->format('d M Y') : ''),
            'steps' => $this->steps($changeRequest),
            'details' => [
                'From' => $placement->company->company_name.' – '.($placement->branch?->branch_name ?? '—'),
                'To' => ($changeRequest->newCompany?->company_name ?? '—').' – '.($changeRequest->newBranch?->branch_name ?? '—'),
                'Lecturer decision' => $lecturerStep ? $lecturerStep->decision->label().' by '.($lecturerStep->approver?->displayName() ?? 'lecturer') : '—',
                'Lecturer remarks' => $lecturerStep?->remarks ?? '—',
                'Supporting document' => $changeRequest->supporting_document ? basename($changeRequest->supporting_document) : '—',
                'Days completed' => $placement->logbookEntries()->where('entry_status', '!=', LogbookStatus::Draft)->count().' of 120',
            ] + ($adminStep && $adminStep->decision !== RequestStatus::Pending ? ['Admin remarks' => $adminStep->remarks ?? '—'] : []),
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
                    RequestStatus::Pending => $role === 'admin' ? 'Your action' : 'In review',
                    default => '—',
                },
                'state' => match ($approval?->decision) {
                    RequestStatus::Approved, RequestStatus::Rejected => 'done',
                    RequestStatus::Pending => 'current',
                    default => 'upcoming',
                },
            ];
        }

        $done = $changeRequest->request_status === RequestStatus::Approved;
        $steps[] = ['label' => 'Updated', 'caption' => $done ? 'Done' : '—', 'state' => $done ? 'done' : 'upcoming'];

        return $steps;
    }
}
