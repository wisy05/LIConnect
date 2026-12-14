<?php

namespace App\Http\Controllers\Student;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Company;
use App\Models\UserNotification;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    use ResolvesStudent;

    /**
     * Status groups used by the tabs and stat cards.
     *
     * @var array<string, list<ApplicationStatus>>
     */
    private const GROUPS = [
        'pending' => [ApplicationStatus::Pending, ApplicationStatus::Shortlisted, ApplicationStatus::Interview],
        'accepted' => [ApplicationStatus::Accepted],
        'rejected' => [ApplicationStatus::Rejected, ApplicationStatus::Withdrawn],
    ];

    /**
     * STU-06 · My Applications.
     */
    public function index(Request $request): View
    {
        $applications = $this->student($request)->applications()
            ->with(['position.company', 'position.branch', 'resume', 'letter'])
            ->latest('applied_date')
            ->get();

        $groups = collect(self::GROUPS)->map(fn (array $statuses) => $applications->filter(
            fn (Application $application): bool => in_array($application->application_status, $statuses, true),
        ));

        $tab = $request->query('status', 'all');
        $visible = $groups[$tab] ?? $applications;
        $accepted = $groups['accepted']->first();

        return view('student.applications.index', [
            'applications' => $visible->map(fn (Application $application): array => [
                'id' => $application->application_id,
                'title' => $application->position->position_title,
                'branch' => $application->position->branch?->branch_name ?? '—',
                'allowance' => $application->position->allowance !== null ? 'RM '.number_format((float) $application->position->allowance).' / month' : '—',
                'message' => $application->message_to_company ?? '—',
                'interview' => $application->interview_date?->format('l, d M Y · g:i A'),
                'interview_location' => $application->interview_location,
                'resume' => $application->resume ? ['id' => $application->resume->document_id, 'name' => $application->resume->file_name] : null,
                'letter' => $application->letter ? ['id' => $application->letter->document_id, 'name' => $application->letter->file_name] : null,
                'initials' => $application->position->company->initials(),
                'company' => $application->position->company->company_name,
                'position' => $application->position->position_title.' · '.($application->position->branch?->branch_name ?? '—'),
                'applied' => $application->applied_date->format('d M Y'),
                'documents' => $application->letter_id ? 'Resume, Letter' : 'Resume',
                'status' => $application->application_status->label(),
                'feedback' => $application->company_feedback ?? '—',
            ])->all(),
            'tabs' => [
                'all' => 'All ('.$applications->count().')',
                'pending' => 'Pending ('.$groups['pending']->count().')',
                'accepted' => 'Accepted ('.$groups['accepted']->count().')',
                'rejected' => 'Rejected ('.$groups['rejected']->count().')',
            ],
            'stats' => [
                ['icon' => 'send', 'label' => 'Total submitted', 'value' => (string) $applications->count(), 'hint' => $applications->isNotEmpty() ? 'Since '.$applications->min('applied_date')->format('d M Y') : 'No applications yet'],
                ['icon' => 'clock', 'label' => 'Under review', 'value' => (string) $groups['pending']->count(), 'hint' => 'Awaiting company decision'],
                ['icon' => 'check-circle', 'label' => 'Accepted', 'value' => (string) $groups['accepted']->count(), 'hint' => $accepted ? 'Offer from '.$accepted->position->company->shortName() : 'No offers yet'],
                ['icon' => 'x', 'label' => 'Rejected', 'value' => (string) $groups['rejected']->count(), 'hint' => 'View company feedback'],
            ],
        ]);
    }

    public function store(StoreApplicationRequest $request, Company $company): RedirectResponse
    {
        $student = $this->student($request);

        $application = DB::transaction(function () use ($request, $student, $company): Application {
            $application = Application::create([
                'student_id' => $student->student_id,
                'position_id' => $request->validated('position_id'),
                'document_id' => $request->validated('resume_id'),
                'letter_id' => $request->validated('letter_id'),
                'application_status' => ApplicationStatus::Pending,
                'message_to_company' => $request->validated('message'),
            ]);

            if ($company->user_id) {
                UserNotification::send(
                    $company->user_id,
                    'New application from '.$student->full_name,
                    $student->full_name.' applied for '.$application->position->position_title.'.',
                    'application',
                    $application->application_id,
                    [
                        'Student' => $student->full_name,
                        'Matric no.' => $student->matric_no,
                        'Programme' => $student->programme.' – '.Lookups::programmeName($student->programme),
                        'CGPA' => $student->cgpa !== null ? number_format((float) $student->cgpa, 2) : null,
                        'Position' => $application->position->position_title,
                        'Applied on' => now()->format('d M Y, g:i A'),
                        'Message from student' => $request->validated('message'),
                    ],
                    route('company.applications.show', $application),
                );
            }

            return $application;
        });

        return redirect()->route('student.applications.index')
            ->with('status', 'Application for '.$application->position->position_title.' submitted. You can track it here.');
    }
}
