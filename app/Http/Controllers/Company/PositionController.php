<?php

namespace App\Http\Controllers\Company;

use App\Enums\PositionStatus;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\SavePositionRequest;
use App\Models\InternshipPosition;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    use ResolvesCompany;

    /**
     * COM-03 · Internship Positions.
     */
    public function index(Request $request): View
    {
        $company = $this->company($request);
        $search = trim((string) $request->query('q'));

        $positions = $company->positions()
            ->with('branch')
            ->withCount('applications')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('position_title', 'like', "%{$search}%")
                ->orWhere('requirements', 'like', "%{$search}%")))
            ->when($request->query('branch'), fn (Builder $query, string $branch) => $query->where('branch_id', $branch))
            ->when(PositionStatus::tryFrom((string) $request->query('status')), fn (Builder $query, PositionStatus $status) => $query->where('position_status', $status))
            ->orderBy('position_id')
            ->get();

        return view('company.positions.index', [
            'positions' => $positions->map(fn (InternshipPosition $position): array => [
                'id' => $position->position_id,
                'title' => $position->position_title,
                'skills' => $position->requirements ?? '—',
                'vacancies' => $position->vacancies,
                'branch_label' => $position->branch?->branch_name ?? '—',
                'deadline' => $position->application_deadline?->format('d M Y') ?? '—',
                'applicants' => $position->applications_count,
                'status' => $position->effectiveStatus()->label(),
            ])->all(),
            'branches' => $this->branchOptions($company),
            'statuses' => PositionStatus::options(),
        ]);
    }

    /**
     * COM-04 · Create Internship Position.
     */
    public function create(Request $request): View
    {
        return view('company.positions.form', $this->formData($request));
    }

    public function store(SavePositionRequest $request): RedirectResponse
    {
        $company = $this->company($request);
        $isDraft = $request->input('action') === 'draft';

        $company->positions()->create($this->attributes($request) + [
            'position_status' => $isDraft ? PositionStatus::Draft : PositionStatus::Open,
        ]);

        return redirect()->route('company.positions.index')->with('status', $isDraft
            ? 'Position saved as draft.'
            : 'Position published to students.');
    }

    public function edit(Request $request, InternshipPosition $position): View
    {
        $this->authorizePosition($request, $position);

        return view('company.positions.form', $this->formData($request, $position));
    }

    /**
     * "Save as Draft" keeps (or moves) the position to draft; "Publish"
     * opens it to students.
     */
    public function update(SavePositionRequest $request, InternshipPosition $position): RedirectResponse
    {
        $this->authorizePosition($request, $position);

        $position->update($this->attributes($request) + [
            'position_status' => $request->input('action') === 'draft' ? PositionStatus::Draft : PositionStatus::Open,
        ]);

        return redirect()->route('company.positions.index')->with('status', 'Position updated.');
    }

    private function authorizePosition(Request $request, InternshipPosition $position): void
    {
        abort_unless($position->company_id === $this->company($request)->company_id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SavePositionRequest $request): array
    {
        return [
            'position_title' => $request->validated('title'),
            'branch_id' => $request->validated('branch'),
            'vacancies' => $request->validated('vacancies') ?? 1,
            'description' => $request->validated('description'),
            'requirements' => $request->validated('requirements'),
            'allowance' => $request->validated('allowance'),
            'application_deadline' => $request->validated('deadline'),
            'start_date' => $request->validated('start_date'),
            'end_date' => $request->validated('end_date'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, ?InternshipPosition $position = null): array
    {
        $company = $this->company($request);
        $headquarters = $company->headquarters;

        return [
            'position' => $position ? [
                'id' => $position->position_id,
                'title' => $position->position_title,
                'branch' => $position->branch_id,
                'vacancies' => $position->vacancies,
                'description' => $position->description,
                'requirements' => $position->requirements,
                'skills' => $position->requirements,
                'allowance' => $position->allowance !== null ? (int) $position->allowance : null,
                'deadline_date' => $position->application_deadline?->toDateString(),
                'start_date' => $position->start_date?->toDateString(),
                'end_date' => $position->end_date?->toDateString(),
            ] : null,
            'defaultBranch' => $headquarters?->branch_id,
            'preview' => [
                'initials' => $company->initials(),
                'company' => $company->shortName().' · '.($position?->branch?->branch_name ?? $headquarters?->branch_name ?? ''),
                'deadline' => $position?->application_deadline ? 'Apply by '.$position->application_deadline->format('d M') : 'Set an application deadline',
            ],
            'branches' => $this->branchOptions($company),
        ];
    }
}
