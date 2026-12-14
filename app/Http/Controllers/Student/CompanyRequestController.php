<?php

namespace App\Http\Controllers\Student;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreCompanyRequestRequest;
use App\Models\CompanyRequest;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyRequestController extends Controller
{
    use ResolvesStudent;

    /**
     * STU-05 · Request a New Company.
     */
    public function create(Request $request): View
    {
        return view('student.companies.request', [
            'industries' => Lookups::industries(),
            'requests' => $this->student($request)->companyRequests()->latest('requested_at')->get()
                ->map(fn (CompanyRequest $companyRequest): array => [
                    'name' => $companyRequest->company_name,
                    'submitted' => $companyRequest->requested_at->format('d M Y'),
                    'status' => $companyRequest->request_status->label(),
                ])->all(),
            'steps' => [
                ['title' => 'Submit request', 'text' => 'You fill in the company details', 'state' => 'done'],
                ['title' => 'Admin verification', 'text' => 'Admin checks SSM & contact details', 'state' => 'current'],
                ['title' => 'Admin adds company', 'text' => 'Company appears in the directory', 'state' => 'upcoming'],
                ['title' => 'Apply', 'text' => 'You can now apply to the company', 'state' => 'upcoming'],
            ],
        ]);
    }

    public function store(StoreCompanyRequestRequest $request): RedirectResponse
    {
        $student = $this->student($request);

        DB::transaction(function () use ($request, $student): void {
            $companyRequest = CompanyRequest::create([
                'student_id' => $student->student_id,
                'company_name' => $request->validated('name'),
                'ssm_no' => $request->validated('ssm_no'),
                'industry' => $request->validated('industry'),
                'address' => $request->validated('address'),
                'contact_person' => $request->validated('contact_person'),
                'contact_email' => $request->validated('contact_email'),
                'contact_no' => $request->validated('contact_phone'),
                'reason' => $request->validated('reason'),
                'supporting_doc_path' => $request->file('document')?->store("students/{$student->student_id}/company-requests"),
                'request_status' => RequestStatus::Pending,
            ]);

            User::query()->where('role', UserRole::Admin)->pluck('user_id')->each(
                fn (int $adminId) => UserNotification::send($adminId, 'New company request: '.$companyRequest->company_name, $student->full_name.' asks to add this company to LIConnect.', 'company_request', $companyRequest->company_request_id, [
                    'Company' => $companyRequest->company_name,
                    'SSM no.' => $companyRequest->ssm_no,
                    'Industry' => $companyRequest->industry,
                    'Address' => $companyRequest->address,
                    'HR contact' => trim($companyRequest->contact_person.' · '.$companyRequest->contact_email.' · '.$companyRequest->contact_no, ' ·'),
                    'Requested by' => $student->full_name.' ('.$student->matric_no.')',
                    'Reason' => $companyRequest->reason,
                ], route('admin.company-requests.show', $companyRequest)),
            );
        });

        return redirect()->route('student.companies.request.create')
            ->with('status', 'Request sent to the LI administrator.');
    }
}
