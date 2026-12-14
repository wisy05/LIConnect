<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideCompanyRequestRequest;
use App\Models\CompanyRequest;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\CompanyOnboarding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyRequestController extends Controller
{
    /**
     * SSM numbers: 12-digit new format, or the old "1234567-X" format.
     */
    private const SSM_PATTERN = '/^(\d{12}|\d{6,7}-[A-Z])(\s*\(.+\))?$/';

    /**
     * ADM-04 · Review a student's new company request.
     */
    public function show(Request $request, CompanyRequest $companyRequest): View
    {
        $companyRequest->load('student');
        abort_unless($request->user()->managesFaculty($companyRequest->student->faculty), 404);
        $duplicate = CompanyOnboarding::duplicateOf($companyRequest->company_name, $companyRequest->ssm_no);
        $document = $companyRequest->supporting_doc_path;

        return view('admin.companies.review', ['companyRequest' => self::listRow($companyRequest) + [
            'code' => self::reference($companyRequest),
            'requested_by' => $companyRequest->student->full_name.' ('.$companyRequest->student->matric_no.') on '.$companyRequest->requested_at->format('d M Y'),
            'details' => [
                'Company name' => $companyRequest->company_name,
                'SSM registration no.' => $companyRequest->ssm_no ?? '—',
                'Industry' => $companyRequest->industry ?? '—',
                'Address' => $companyRequest->address ?? '—',
                'HR contact' => $companyRequest->contact_person ?? '—',
                'Contact email' => $companyRequest->contact_email ?? '—',
                'Contact no.' => $companyRequest->contact_no ?? '—',
                'Admin remarks' => $companyRequest->admin_remarks ?? '—',
            ],
            'reason' => $companyRequest->reason ?? '—',
            'document' => [
                'name' => $document ? self::documentName($companyRequest) : 'No document attached',
                'meta' => match (true) {
                    ! $document => 'The student did not upload a supporting document',
                    Storage::exists($document) => 'Supporting document · '.mb_strtoupper(pathinfo($document, PATHINFO_EXTENSION)).' · '.Number::fileSize(Storage::size($document), precision: 1),
                    default => 'Supporting document · file not found on the server',
                },
                'url' => $document && Storage::exists($document) ? route('admin.company-requests.document', $companyRequest) : null,
            ],
            'checklist' => [
                ['label' => 'SSM number format valid', 'passed' => (bool) preg_match(self::SSM_PATTERN, (string) $companyRequest->ssm_no)],
                ['label' => $duplicate ? 'Already registered as '.$duplicate->company_name.' (approval links the request)' : 'Not a duplicate of existing company', 'passed' => $duplicate === null],
                ['label' => 'Contact HR to confirm internship programme', 'passed' => false],
            ],
        ]]);
    }

    /**
     * "Preview": open the student's supporting document in the browser.
     */
    public function document(Request $request, CompanyRequest $companyRequest): StreamedResponse|RedirectResponse
    {
        abort_unless($request->user()->managesFaculty($companyRequest->student->faculty), 404);

        $path = $companyRequest->supporting_doc_path;

        if (! $path || ! Storage::exists($path)) {
            return redirect()->route('admin.company-requests.show', $companyRequest)
                ->with('error', 'The supporting document for this request is not available.');
        }

        return Storage::response($path, self::documentName($companyRequest), [], 'inline');
    }

    /**
     * A readable file name: uploads are stored under random names, so those
     * are shown as "Supporting_Document_<Company>.<ext>".
     */
    private static function documentName(CompanyRequest $companyRequest): string
    {
        $file = basename((string) $companyRequest->supporting_doc_path);
        $extension = pathinfo($file, PATHINFO_EXTENSION) ?: 'pdf';

        return preg_match('/^[A-Za-z0-9]{30,}\./', $file)
            ? 'Supporting_Document_'.str($companyRequest->company_name)->studly().'.'.$extension
            : $file;
    }

    public function decide(DecideCompanyRequestRequest $request, CompanyRequest $companyRequest): RedirectResponse
    {
        abort_unless($companyRequest->request_status === RequestStatus::Pending && $request->user()->managesFaculty($companyRequest->student->faculty), 404);

        $remarks = $request->validated('remarks');

        if ($request->validated('decision') === 'reject') {
            $companyRequest->update([
                'request_status' => RequestStatus::Rejected,
                'admin_remarks' => $remarks,
                'user_id' => $request->user()->user_id,
                'decided_at' => now(),
            ]);

            UserNotification::send($companyRequest->student->user_id, 'Company request rejected: '.$companyRequest->company_name, 'The LI administrator could not add this company to LIConnect.', 'company_request', $companyRequest->company_request_id, [
                'Company' => $companyRequest->company_name,
                'Requested on' => $companyRequest->requested_at->format('d M Y'),
                'Decision' => 'Rejected',
                'Reason from admin' => $remarks,
            ], route('student.companies.request.create'));

            return redirect()->route('admin.companies.index', ['tab' => 'requests'])->with('status', 'Company request rejected.');
        }

        $duplicate = CompanyOnboarding::duplicateOf($companyRequest->company_name, $companyRequest->ssm_no);

        if ($duplicate) {
            CompanyOnboarding::approveRequest($companyRequest, $duplicate, $request->user(), $remarks);

            return redirect()->route('admin.companies.index', ['tab' => 'requests'])
                ->with('status', $duplicate->company_name.' is already registered. The request was linked to it.');
        }

        if (! $companyRequest->contact_email || User::query()->where('email', mb_strtolower($companyRequest->contact_email))->exists()) {
            return back()->withErrors(['decision' => 'The HR contact email is missing or already used. Use “Add Company” to register this company with a different HR email.']);
        }

        $company = CompanyOnboarding::register([
            'name' => $companyRequest->company_name,
            'ssm_no' => $companyRequest->ssm_no,
            'industry' => $companyRequest->industry,
            'address' => $companyRequest->address,
            'email' => $companyRequest->contact_email,
            'phone' => $companyRequest->contact_no,
            'hr_name' => $companyRequest->contact_person,
            'hr_email' => $companyRequest->contact_email,
        ], source: $companyRequest, admin: $request->user());

        if ($remarks) {
            $companyRequest->update(['admin_remarks' => $remarks]);
        }

        return redirect()->route('admin.companies.index', ['tab' => 'requests'])
            ->with('status', $company->company_name.' approved and added to the directory. An invitation was sent to the HR contact.');
    }

    /**
     * Human reference, e.g. #CR-2026-021.
     */
    public static function reference(CompanyRequest $companyRequest): string
    {
        return sprintf('#CR-%s-%03d', $companyRequest->requested_at->format('Y'), $companyRequest->company_request_id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function listRow(CompanyRequest $companyRequest): array
    {
        return [
            'id' => $companyRequest->company_request_id,
            'initials' => str($companyRequest->company_name)->explode(' ')->filter()->take(2)->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''),
            'name' => $companyRequest->company_name,
            'meta' => 'SSM '.($companyRequest->ssm_no ?? '—'),
            'industry' => $companyRequest->industry ?? '—',
            'location' => CompanyOnboarding::stateFrom($companyRequest->address) ?? $companyRequest->address ?? '—',
            'student' => $companyRequest->student->full_name,
            'programme' => $companyRequest->student->programme,
            'date' => $companyRequest->requested_at->format('d M'),
            'status' => $companyRequest->request_status->label(),
        ];
    }
}
