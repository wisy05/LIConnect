<?php

namespace App\Http\Controllers\Student;

use App\Enums\PositionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Models\Company;
use App\Models\InternshipPosition;
use App\Models\StudentDocument;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    use ResolvesStudent;

    /**
     * STU-03 · Find Companies (only companies approved by the LI admin).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $companies = Company::query()
            ->where('approval_status', 'approved')
            ->with('headquarters')
            ->withCount(['positions' => fn (Builder $query) => $query->acceptingApplications()])
            ->withMax(['positions as max_allowance' => fn (Builder $query) => $query->acceptingApplications()], 'allowance')
            ->withMin(['positions as min_allowance' => fn (Builder $query) => $query->acceptingApplications()], 'allowance')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('company_name', 'like', "%{$search}%")
                ->orWhereHas('positions', fn (Builder $query) => $query
                    ->where('position_title', 'like', "%{$search}%")
                    ->orWhere('requirements', 'like', "%{$search}%"))))
            ->when($request->query('industry'), fn (Builder $query, string $industry) => $query->where('industry', $industry))
            ->when($request->query('state'), fn (Builder $query, string $state) => $query->whereHas('branches', fn (Builder $query) => $query->where('state', $state)))
            ->when($request->query('allowance'), fn (Builder $query, string $minimum) => $query->whereHas('positions', fn (Builder $query) => $query
                ->acceptingApplications()
                ->where('allowance', '>=', (int) $minimum)))
            ->orderBy('company_name')
            ->get();

        return view('student.companies.index', [
            'companies' => $companies->map(fn (Company $company): array => [
                'id' => $company->company_id,
                'initials' => $company->initials(),
                'name' => $company->company_name,
                'industry' => $company->industry,
                'location' => $company->headquarters ? $company->headquarters->branch_name.' · HQ' : $company->address,
                'positions' => $company->positions_count,
                'allowance' => self::allowanceRange($company->min_allowance, $company->max_allowance),
                'status' => 'Verified',
            ])->all(),
            'total' => $companies->count(),
            'filters' => [
                'industry' => Lookups::industries(),
                'state' => Lookups::states(),
                'allowance' => Lookups::ALLOWANCE_FILTERS,
            ],
        ]);
    }

    /**
     * STU-04 · Company Details & Apply.
     */
    public function show(Request $request, Company $company): View
    {
        abort_unless($company->approval_status === 'approved', 404);

        $student = $this->student($request);
        $documents = $student->documents()->latest('uploaded_at')->get();
        $appliedPositionIds = $student->applications()->pluck('position_id')->all();
        $attachment = fn (StudentDocument $document): string => $document->file_name.' (uploaded '.$document->uploaded_at->format('d M Y').')';

        return view('student.companies.show', [
            'company' => [
                'id' => $company->company_id,
                'name' => $company->company_name,
                'short_name' => $company->shortName(),
                'industry' => $company->industry,
                'address' => $company->address,
                'email' => $company->contact_email,
                'phone' => $company->contact_no,
                'status' => 'Verified',
            ],
            'positions' => $company->positions()
                ->with('branch')
                ->whereIn('position_status', [PositionStatus::Open, PositionStatus::Closed])
                ->orderBy('position_id')
                ->get()
                ->sortBy(fn (InternshipPosition $position): int => $position->position_status === PositionStatus::Open ? 0 : 1)
                ->values()
                ->map(fn (InternshipPosition $position): array => [
                    'id' => $position->position_id,
                    'title' => $position->position_title,
                    'skills' => $position->requirements,
                    'branch' => $position->branch?->branch_name ?? '—',
                    'branch_full' => $position->branch?->branch_name ?? $company->address,
                    'deadline' => $position->application_deadline?->format('d M Y') ?? '—',
                    'allowance' => $position->allowance !== null ? 'RM '.number_format((float) $position->allowance).' / month' : '—',
                    'status' => $position->effectiveStatus()->label(),
                    'already_applied' => in_array($position->position_id, $appliedPositionIds, true),
                ])->all(),
            'attachments' => [
                'resumes' => $documents->where('document_type', 'resume')->mapWithKeys(fn (StudentDocument $document): array => [$document->document_id => $attachment($document)])->all(),
                'letters' => $documents->where('document_type', 'letter')->mapWithKeys(fn (StudentDocument $document): array => [$document->document_id => $attachment($document)])->all(),
            ],
        ]);
    }

    /**
     * "RM 800 – 1,200 / month" for the company card (null when no open position has an allowance).
     */
    private static function allowanceRange(mixed $minimum, mixed $maximum): ?string
    {
        if ($maximum === null) {
            return null;
        }

        return 'RM '.number_format((float) $minimum).((float) $minimum === (float) $maximum ? '' : ' – '.number_format((float) $maximum)).' / month';
    }
}
