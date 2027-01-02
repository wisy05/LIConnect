<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCompanyRequest;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Support\CompanyOnboarding;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /**
     * Company list tabs => COMPANY_REQUEST status (registered = COMPANY rows).
     *
     * @var array<string, RequestStatus|null>
     */
    private const TABS = [
        'registered' => null,
        'requests' => RequestStatus::Pending,
        'rejected' => RequestStatus::Rejected,
    ];

    /**
     * ADM-03 · Companies (registered / new requests / rejected).
     */
    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'requests';
        $faculty = $request->user()->managedFaculty();
        $requestCounts = CompanyRequest::query()->inFaculty($faculty)->selectRaw('request_status, COUNT(*) as total')->groupBy('request_status')->pluck('total', 'request_status');
        $registeredCount = Company::query()->where('approval_status', '!=', 'pending')->count();

        $rows = $tab === 'registered'
            ? Company::query()
                ->where('approval_status', '!=', 'pending')
                ->with(['user', 'headquarters'])
                ->withCount('branches')
                ->orderBy('company_name')
                ->get()
                ->map(fn (Company $company): array => [
                    'initials' => $company->initials(),
                    'name' => $company->company_name,
                    'meta' => 'SSM '.($company->ssm_no ?? '—'),
                    'industry' => $company->industry ?? '—',
                    'location' => $company->headquarters?->branch_name ?? $company->address ?? '—',
                    'branches' => $company->branches_count,
                    'status' => match (true) {
                        $company->approval_status === 'hidden' => 'Hidden',
                        $company->user === null => 'No HR account',
                        default => $company->user->account_status->label(),
                    },
                ])->all()
            : CompanyRequest::query()
                ->inFaculty($faculty)
                ->where('request_status', self::TABS[$tab])
                ->with('student')
                ->latest('requested_at')
                ->get()
                ->map(fn (CompanyRequest $companyRequest): array => CompanyRequestController::listRow($companyRequest))
                ->all();

        return view('admin.companies.index', [
            'tab' => $tab,
            'rows' => $rows,
            'requestCount' => (int) ($requestCounts[RequestStatus::Pending->value] ?? 0),
            'tabs' => [
                'registered' => 'Registered ('.$registeredCount.')',
                'requests' => 'New requests ('.($requestCounts[RequestStatus::Pending->value] ?? 0).')',
                'rejected' => 'Rejected ('.($requestCounts[RequestStatus::Rejected->value] ?? 0).')',
            ],
        ]);
    }

    /**
     * Add New Company (direct entry or from a student request).
     */
    public function create(Request $request): View
    {
        $pending = CompanyRequest::query()->inFaculty($request->user()->managedFaculty())->where('request_status', RequestStatus::Pending)->with('student')->latest('requested_at')->get();
        $source = $request->query('source', $pending->first()?->company_request_id ?? 'direct');
        $companyRequest = $source === 'direct' ? null : $pending->firstWhere('company_request_id', (int) $source);

        return view('admin.companies.create', [
            'industries' => Lookups::industries(),
            'sources' => ['direct' => 'Direct entry by admin'] + $pending
                ->mapWithKeys(fn (CompanyRequest $row): array => [$row->company_request_id => 'Student request '.CompanyRequestController::reference($row).' · '.$row->company_name])
                ->all(),
            'sourceKey' => $companyRequest ? (string) $companyRequest->company_request_id : 'direct',
            'companyRequest' => $companyRequest ? [
                'student' => $companyRequest->student->full_name,
                'date' => $companyRequest->requested_at->format('d M Y'),
                'status' => $companyRequest->request_status->label(),
            ] : null,
            'prefill' => $companyRequest ? [
                'name' => $companyRequest->company_name,
                'ssm_no' => $companyRequest->ssm_no,
                'industry' => $companyRequest->industry,
                'address' => $companyRequest->address,
                'email' => $companyRequest->contact_email,
                'phone' => $companyRequest->contact_no,
                'hr_name' => $companyRequest->contact_person,
                'hr_email' => $companyRequest->contact_email,
            ] : [],
            'approvalStatuses' => StoreCompanyRequest::approvalStatuses(),
            'branches' => [],
        ]);
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $company = CompanyOnboarding::register([
            ...$request->safe()->only(['name', 'ssm_no', 'industry', 'address', 'email', 'phone', 'website', 'approval_status', 'hr_name', 'hr_email']),
            'certificate_path' => $request->file('certificate')?->store('companies/certificates'),
        ], array_values($request->validated('branches', [])), $request->sourceRequest(), $request->user());

        return redirect()->route('admin.companies.index', ['tab' => 'registered'])
            ->with('status', $company->company_name.' saved and an invitation was sent to '.$company->user->email.'.');
    }
}
