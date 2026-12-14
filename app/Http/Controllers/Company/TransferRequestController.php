<?php

namespace App\Http\Controllers\Company;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\DecideTransferRequest;
use App\Models\ChangeApproval;
use App\Models\PlacementChangeRequest;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransferRequestController extends Controller
{
    use ResolvesCompany;

    /**
     * Stepper labels in approval order: CHANGE_APPROVAL.approver_role => label.
     *
     * @var array<string, string>
     */
    private const STEPS = [
        'faculty_supervisor' => 'Faculty supervisor',
        'admin' => 'LI admin',
        'company' => 'Company / branch',
    ];

    /**
     * COM-08 · Transfer Requests: placement changes that need this
     * company's confirmation (the last approval step).
     */
    public function index(Request $request): View
    {
        $company = $this->company($request);
        $approvals = $this->companyApprovals($request);
        $pending = $approvals->where('decision', RequestStatus::Pending)->values();
        $history = $approvals->where('decision', '!=', RequestStatus::Pending)->sortByDesc('decided_at')->values();

        $selected = $pending->firstWhere('request_id', (int) $request->query('transfer')) ?? $pending->first();
        $changeRequest = $selected?->changeRequest;
        $placement = $changeRequest?->placement;

        return view('company.transfers.index', [
            'pending' => $pending->map(fn (ChangeApproval $approval): array => $this->listItem($approval))->all(),
            'history' => $history->map(fn (ChangeApproval $approval): array => $this->listItem($approval, withDate: true))->all(),
            'detail' => $changeRequest ? [
                'id' => $changeRequest->request_id,
                'reference' => $changeRequest->reference(),
                'name' => $placement->student->full_name,
                'summary' => ($changeRequest->change_type === 'branch' ? 'Change of branch' : 'Change of company').' · effective '.$changeRequest->effective_date?->format('d M Y'),
                'status' => $selected->decision->label(),
                'from' => $placement->company->shortName().' – '.($placement->branch?->branch_name ?? '—'),
                'to' => $changeRequest->newCompany?->shortName().' – '.($changeRequest->newBranch?->branch_name ?? '—'),
                'justification' => $changeRequest->justification,
                'document' => basename((string) $changeRequest->supporting_document),
                'report_date' => $changeRequest->effective_date?->toDateString(),
                'supervisor_hint' => $changeRequest->new_supervisor_name,
                'steps' => $this->steps($changeRequest),
            ] : null,
            'supervisors' => $this->supervisorOptions($company),
        ]);
    }

    public function decide(DecideTransferRequest $request, PlacementChangeRequest $changeRequest): RedirectResponse
    {
        $approval = $changeRequest->approvals()
            ->where('approver_role', UserRole::Company->value)
            ->where('user_id', $request->user()->user_id)
            ->where('decision', RequestStatus::Pending)
            ->first() ?? abort(404);

        $confirmed = $request->validated('decision') === 'confirm';

        DB::transaction(function () use ($request, $changeRequest, $approval, $confirmed): void {
            $approval->update([
                'decision' => $confirmed ? RequestStatus::Approved : RequestStatus::Rejected,
                'remarks' => $request->validated('remarks'),
                'decided_at' => now(),
            ]);

            $changeRequest->update([
                'request_status' => $confirmed ? RequestStatus::Approved : RequestStatus::Rejected,
                'report_date' => $confirmed ? $request->validated('report_date') : null,
            ]);

            $placement = $changeRequest->placement;

            if ($confirmed) {
                $placement->update([
                    'company_id' => $changeRequest->new_company_id,
                    'branch_id' => $changeRequest->new_branch_id,
                    'company_sv_id' => $request->validated('supervisor'),
                ]);
            }

            $message = $confirmed
                ? 'Report to '.$changeRequest->newBranch?->branch_name.' on '.$changeRequest->report_date?->format('d M Y')
                : ($request->validated('remarks') ?? 'Rejected by the company.');

            $details = [
                'Request' => $changeRequest->reference(),
                'Student' => $placement->student->full_name,
                'New company' => $changeRequest->newCompany?->company_name,
                'New branch' => $changeRequest->newBranch?->branch_name,
                'Report on' => $confirmed ? $changeRequest->report_date?->format('l, d F Y') : null,
                'Company supervisor' => $confirmed ? $placement->fresh('companySupervisor')->companySupervisor?->full_name : null,
                'Decision' => $confirmed ? 'Confirmed by the company' : 'Rejected by the company',
                'Remarks' => $request->validated('remarks'),
            ];

            UserNotification::send($placement->student->user_id, 'Placement change '.$changeRequest->reference().($confirmed ? ' confirmed' : ' rejected'), $message, 'change_request', $changeRequest->request_id, $details, route('student.placement-changes.index'));

            if ($placement->lecturer) {
                UserNotification::send($placement->lecturer->user_id, 'Placement change '.$changeRequest->reference().($confirmed ? ' completed' : ' rejected by company'), $placement->student->full_name.($confirmed ? ' moves to '.$changeRequest->newBranch?->branch_name.'.' : '’s transfer was rejected by the company.'), 'change_request', $changeRequest->request_id, $details, route('lecturer.change-requests.index', ['request' => $changeRequest->request_id]));
            }
        });

        return redirect()->route('company.transfers.index')->with('status', $confirmed
            ? 'Transfer confirmed. The student’s placement has been updated.'
            : 'Transfer request rejected.');
    }

    /**
     * Company-step approvals addressed to the signed-in HR account.
     *
     * @return Collection<int, ChangeApproval>
     */
    private function companyApprovals(Request $request): Collection
    {
        return ChangeApproval::query()
            ->where('user_id', $request->user()->user_id)
            ->where('approver_role', UserRole::Company->value)
            ->with([
                'changeRequest.approvals',
                'changeRequest.placement.student.user',
                'changeRequest.placement.company',
                'changeRequest.placement.branch',
                'changeRequest.newCompany',
                'changeRequest.newBranch',
            ])
            ->get();
    }

    /**
     * @return array{id: int, initials: string, name: string, route: string, status: string}
     */
    private function listItem(ChangeApproval $approval, bool $withDate = false): array
    {
        $changeRequest = $approval->changeRequest;
        $placement = $changeRequest->placement;
        $route = $placement->company_id === $changeRequest->new_company_id && $approval->decision === RequestStatus::Pending
            ? ($placement->branch?->branch_name ?? '—').' → '.($changeRequest->newBranch?->branch_name ?? '—')
            : 'To '.$changeRequest->newCompany?->shortName().' '.($changeRequest->newBranch?->branch_name ?? '');

        return [
            'id' => $changeRequest->request_id,
            'initials' => $placement->student->user->initials(),
            'name' => $placement->student->full_name,
            'route' => $route.($withDate ? ' · '.$changeRequest->request_date->format('M Y') : ''),
            'status' => $approval->decision === RequestStatus::Approved ? 'Confirmed' : $approval->decision->label(),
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
                    RequestStatus::Pending => $role === 'company' ? 'Your action' : 'In review',
                    default => '—',
                },
                'state' => match ($approval?->decision) {
                    RequestStatus::Approved => 'done',
                    RequestStatus::Pending => 'current',
                    default => 'upcoming',
                },
            ];
        }

        return $steps;
    }
}
