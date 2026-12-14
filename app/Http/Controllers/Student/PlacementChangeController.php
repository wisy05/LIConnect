<?php

namespace App\Http\Controllers\Student;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StorePlacementChangeRequest;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\PlacementChangeRequest;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlacementChangeController extends Controller
{
    use ResolvesStudent;

    /**
     * Approval steps after submission, in order: CHANGE_APPROVAL.approver_role => stepper label.
     *
     * @var array<string, string>
     */
    private const APPROVAL_STEPS = [
        'faculty_supervisor' => 'Faculty supervisor',
        'admin' => 'LI administrator',
        'company' => 'New branch confirmation',
    ];

    /**
     * STU-11 · Placement Change status (latest request + history).
     */
    public function index(Request $request): View
    {
        $placement = $this->placement($request);
        $requests = $placement?->changeRequests()
            ->with(['approvals.approver', 'newCompany', 'newBranch'])
            ->orderByDesc('request_date')
            ->get() ?? collect();

        /** @var PlacementChangeRequest|null $latest */
        $latest = $requests->first();
        $from = $placement ? $placement->company->company_name.' – '.($placement->branch?->branch_name ?? '—') : '—';

        return view('student.placement-changes.index', [
            'hasPlacement' => $placement !== null,
            'changeRequest' => $latest ? [
                'reference' => $latest->reference(),
                'summary' => ($placement->branch?->branch_name ?? '—').' → '.$this->destination($latest).' · submitted '.$latest->request_date->format('d M Y'),
                'status' => $this->statusLabel($latest),
                'from' => $from,
                'to' => ($latest->newCompany?->company_name ?? '—').' – '.($latest->newBranch?->branch_name ?? '—'),
                'type' => StorePlacementChangeRequest::TYPES[$latest->change_type] ?? ucfirst($latest->change_type),
                'effective' => $latest->effective_date?->format('d M Y') ?? '—',
                'document' => basename((string) $latest->supporting_document) ?: '—',
                'justification' => $latest->justification,
            ] : null,
            'progress' => $latest ? $this->progress($latest) : [],
            'history' => $latest ? $this->history($latest, $request->user()->displayName()) : [],
            'previous' => $requests->skip(1)->map(fn (PlacementChangeRequest $previous): array => [
                'reference' => $previous->reference(),
                'summary' => $this->destination($previous).' · '.$previous->request_date->format('M Y'),
                'status' => $previous->request_status->label(),
            ])->values()->all(),
        ]);
    }

    /**
     * STU-12 · New Placement Change Request.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $placement = $this->placement($request);

        if (! $placement) {
            return $this->withoutPlacement();
        }
        $companies = Company::query()->where('approval_status', 'approved')->with('branches')->orderBy('company_name')->get();

        return view('student.placement-changes.create', [
            'placement' => [
                'initials' => $placement->company->initials(),
                'company' => $placement->company->company_name,
                'branch' => $placement->branch?->branch_name ?? '—',
                'position' => $placement->application?->position?->position_title ?? 'Intern',
                'period' => $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y'),
                'company_supervisor' => $placement->companySupervisor?->full_name ?? 'Not assigned',
                'faculty_supervisor' => $placement->lecturer?->full_name ?? 'Not assigned',
            ],
            'types' => StorePlacementChangeRequest::TYPES,
            'companies' => $companies->pluck('company_name', 'company_id')->all(),
            'selectedCompany' => $placement->company_id,
            'branches' => $companies->flatMap(fn (Company $company) => $company->branches->mapWithKeys(
                fn (CompanyBranch $branch): array => [$branch->branch_id => $company->shortName().' – '.$branch->branch_name],
            ))->all(),
            'selectedBranch' => $placement->company->branches->firstWhere('branch_id', '!=', $placement->branch_id)?->branch_id,
            'flow' => [
                ['title' => '1. Student submits', 'text' => 'With justification & document', 'state' => 'current'],
                ['title' => '2. Faculty supervisor', 'text' => 'Reviews & approves', 'state' => 'upcoming'],
                ['title' => '3. LI administrator', 'text' => 'Verifies & approves', 'state' => 'upcoming'],
                ['title' => '4. New company / branch', 'text' => 'Confirms acceptance', 'state' => 'upcoming'],
                ['title' => '5. Placement updated', 'text' => 'Record changed automatically', 'state' => 'upcoming'],
            ],
        ]);
    }

    /**
     * Save the request; when submitted, the faculty supervisor becomes the
     * first approver (CHANGE_APPROVAL) and is notified.
     */
    public function store(StorePlacementChangeRequest $request): RedirectResponse
    {
        $placement = $this->placement($request);

        if (! $placement) {
            return $this->withoutPlacement();
        }
        $isDraft = $request->input('action') === 'draft';

        DB::transaction(function () use ($request, $placement, $isDraft): void {
            $changeRequest = PlacementChangeRequest::create([
                'placement_id' => $placement->placement_id,
                'change_type' => $request->validated('type'),
                'new_company_id' => $request->validated('company'),
                'new_branch_id' => $request->validated('branch'),
                'new_supervisor_name' => $request->validated('supervisor'),
                'effective_date' => $request->validated('effective_date'),
                'justification' => $request->validated('justification'),
                'supporting_document' => $request->file('document')->store("changes/{$placement->placement_id}"),
                'request_status' => $isDraft ? RequestStatus::Draft : RequestStatus::Pending,
            ]);

            if ($isDraft) {
                return;
            }

            ChangeApproval::create([
                'request_id' => $changeRequest->request_id,
                'user_id' => $placement->lecturer->user_id,
                'approver_role' => UserRole::FacultySupervisor->value,
                'decision' => RequestStatus::Pending,
            ]);

            UserNotification::send(
                $placement->lecturer->user_id,
                'Placement change request '.$changeRequest->reference(),
                $placement->student->full_name.' asks to move to '.$this->destination($changeRequest).'. You are the first approver.',
                'change_request',
                $changeRequest->request_id,
                [
                    'Student' => $placement->student->full_name.' ('.$placement->student->matric_no.')',
                    'Type' => StorePlacementChangeRequest::TYPES[$changeRequest->change_type] ?? ucfirst($changeRequest->change_type),
                    'Current placement' => $placement->company->company_name.' – '.($placement->branch?->branch_name ?? '—'),
                    'Requested placement' => ($changeRequest->newCompany?->company_name ?? '—').' – '.($changeRequest->newBranch?->branch_name ?? '—'),
                    'Effective date' => $changeRequest->effective_date?->format('l, d F Y'),
                    'Justification' => $changeRequest->justification,
                ],
                route('lecturer.change-requests.index', ['request' => $changeRequest->request_id]),
            );
        });

        return redirect()->route('student.placement-changes.index')->with('status', $isDraft
            ? 'Placement change request saved as draft.'
            : 'Placement change request submitted to your faculty supervisor.');
    }

    private function withoutPlacement(): RedirectResponse
    {
        return redirect()->route('student.placement-changes.index')
            ->with('error', 'You can request a placement change once you have an approved placement.');
    }

    private function destination(PlacementChangeRequest $changeRequest): string
    {
        return trim(($changeRequest->newCompany?->shortName() ?? '').' '.($changeRequest->newBranch?->branch_name ?? ''));
    }

    private function statusLabel(PlacementChangeRequest $changeRequest): string
    {
        return $changeRequest->request_status === RequestStatus::Pending ? 'In Review' : $changeRequest->request_status->label();
    }

    /**
     * @return list<array{label: string, caption: string, state: string}>
     */
    private function progress(PlacementChangeRequest $changeRequest): array
    {
        $steps = [['label' => 'Submitted', 'caption' => $changeRequest->request_date->format('d M Y'), 'state' => $changeRequest->request_status === RequestStatus::Draft ? 'current' : 'done']];
        $blocked = $changeRequest->request_status === RequestStatus::Draft;

        foreach (self::APPROVAL_STEPS as $role => $label) {
            $approval = $changeRequest->approvals->firstWhere('approver_role', $role);
            $decision = $approval?->decision;

            $steps[] = [
                'label' => $label,
                'caption' => match (true) {
                    $decision === RequestStatus::Approved => 'Approved '.$approval->decided_at?->format('d M'),
                    $decision === RequestStatus::Rejected => 'Rejected',
                    $decision === RequestStatus::Pending => 'In review',
                    default => 'Waiting',
                },
                'state' => match (true) {
                    $blocked => 'upcoming',
                    $decision === RequestStatus::Approved => 'done',
                    $decision === RequestStatus::Pending => 'current',
                    default => 'upcoming',
                },
            ];

            $blocked = $blocked || $decision !== RequestStatus::Approved;
        }

        $steps[] = ['label' => 'Placement updated', 'caption' => $changeRequest->request_status === RequestStatus::Approved ? 'Done' : '—', 'state' => $changeRequest->request_status === RequestStatus::Approved ? 'done' : 'upcoming'];

        return $steps;
    }

    /**
     * Newest first: approval decisions, then the submission itself.
     *
     * @return list<array{title: string, text: string, meta: string, state: string}>
     */
    private function history(PlacementChangeRequest $changeRequest, string $studentName): array
    {
        $items = $changeRequest->approvals->sortByDesc(fn (ChangeApproval $approval) => $approval->decided_at ?? now())
            ->map(fn (ChangeApproval $approval): array => [
                'title' => $approval->approver->displayName().match ($approval->decision) {
                    RequestStatus::Approved => ' approved',
                    RequestStatus::Rejected => ' rejected',
                    default => '',
                },
                'text' => $approval->remarks ? '“'.$approval->remarks.'”' : 'Reviewing request',
                'meta' => $approval->decided_at?->format('d M') ?? 'Now',
                'state' => match ($approval->decision) {
                    RequestStatus::Approved => 'done',
                    RequestStatus::Rejected => 'rejected',
                    default => 'current',
                },
            ])->values()->all();

        $items[] = ['title' => 'Request submitted', 'text' => 'By '.$studentName, 'meta' => $changeRequest->request_date->format('d M'), 'state' => 'done'];

        return $items;
    }
}
