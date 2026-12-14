<?php

namespace App\Http\Controllers\Company;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\DecideApplicationRequest;
use App\Models\Application;
use App\Models\StudentDocument;
use App\Models\UserNotification;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    use ResolvesCompany;

    /**
     * COM-05 · Student Applications.
     */
    public function index(Request $request): View
    {
        $company = $this->company($request);
        $search = trim((string) $request->query('q'));
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));

        $all = Application::query()
            ->whereHas('position', fn (Builder $query) => $query->where('company_id', $company->company_id))
            ->with(['student.user', 'position'])
            ->latest('applied_date')
            ->get();

        $filtered = $all
            ->when($status, fn ($applications) => $applications->where('application_status', $status))
            ->when($search !== '', fn ($applications) => $applications->filter(fn (Application $application): bool => str_contains(
                mb_strtolower($application->student->full_name.' '.$application->student->matric_no),
                mb_strtolower($search),
            )))
            ->when($request->query('position'), fn ($applications, string $position) => $applications->where('position_id', (int) $position))
            ->when($request->query('programme'), fn ($applications, string $programme) => $applications->filter(fn (Application $application): bool => $application->student->programme === $programme));

        $statuses = collect(ApplicationStatus::cases())->reject(fn (ApplicationStatus $case): bool => $case === ApplicationStatus::Withdrawn);

        return view('company.applications.index', [
            'applications' => $filtered->map(fn (Application $application): array => $this->applicationRow($application))->all(),
            'summary' => trans_choice(':count application|:count applications', $all->count()).' across '
                .trans_choice(':count open position|:count open positions', $company->positions()->where('position_status', 'open')->count()).'.',
            'tabs' => ['all' => 'All ('.$all->count().')'] + $statuses->mapWithKeys(fn (ApplicationStatus $case): array => [
                $case->value => $case->label().' ('.$all->where('application_status', $case)->count().')',
            ])->all(),
            'positions' => $company->positions()->orderBy('position_title')->pluck('position_title', 'position_id')->all(),
            'programmes' => array_combine(Lookups::programmeCodes(), Lookups::programmeCodes()),
        ]);
    }

    /**
     * COM-06 · Application Review.
     */
    public function show(Request $request, Application $application): View
    {
        $this->authorizeApplication($request, $application);
        $application->load(['student.user', 'position.branch', 'resume', 'letter']);
        $student = $application->student;
        $position = $application->position;
        $decided = $application->application_status !== ApplicationStatus::Pending;

        return view('company.applications.show', [
            'application' => [
                'id' => $application->application_id,
                'name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'programme_name' => $student->programme.' – '.Lookups::programmeName($student->programme),
                'faculty' => $student->faculty,
                'cgpa' => number_format((float) $student->cgpa, 2),
                'email' => $student->user->email,
                'phone' => $student->phone_no ?? '—',
                'position' => $position->position_title,
                'branch' => $position->branch?->branch_name ?? '—',
                'applied_full' => $application->applied_date->format('d M Y'),
                'period' => $position->start_date && $position->end_date
                    ? $position->start_date->format('d M').' – '.$position->end_date->format('d M Y')
                    : '—',
                'status' => $application->application_status->label(),
                'message' => $application->message_to_company ?? 'No message.',
                'documents' => collect([$application->resume, $application->letter])->filter()->map(fn (StudentDocument $document): array => [
                    'name' => $document->file_name,
                    'meta' => ($document->document_type === 'resume' ? 'Resume' : 'Application letter').' · uploaded '.$document->uploaded_at->format('d M Y'),
                ])->values()->all(),
                'history' => [
                    ['title' => 'Application received', 'text' => 'Via LIConnect', 'meta' => $application->applied_date->format('d M'), 'state' => 'done'],
                    ...($application->interview_date ? [['title' => 'Interview', 'text' => $application->interview_date->format('d M Y, g:i A'), 'meta' => $application->interview_date->format('d M'), 'state' => 'done']] : []),
                    ['title' => 'Decision', 'text' => $application->application_status->label(), 'meta' => '—', 'state' => $decided ? 'done' : 'current'],
                ],
            ],
            'decisions' => DecideApplicationRequest::DECISIONS,
        ]);
    }

    public function decide(DecideApplicationRequest $request, Application $application): RedirectResponse
    {
        $this->authorizeApplication($request, $application);

        $status = DecideApplicationRequest::STATUSES[$request->validated('decision')];

        DB::transaction(function () use ($request, $application, $status): void {
            $isInterview = $status === ApplicationStatus::Interview;

            $application->update([
                'application_status' => $status,
                'interview_date' => $isInterview ? $request->validated('interview_at') : $application->interview_date,
                'interview_location' => $isInterview ? $request->validated('interview_location') : $application->interview_location,
                'company_feedback' => $request->validated('feedback') ?? $application->company_feedback,
            ]);

            $position = $application->position;
            $company = $position->company;
            $interviewAt = $isInterview ? $application->interview_date : null;

            UserNotification::send(
                $application->student->user_id,
                match ($status) {
                    ApplicationStatus::Interview => 'Interview scheduled – '.$company->shortName(),
                    ApplicationStatus::Shortlisted => 'You have been shortlisted – '.$company->shortName(),
                    ApplicationStatus::Accepted => 'Application accepted – '.$company->shortName(),
                    ApplicationStatus::Rejected => 'Application not successful – '.$company->shortName(),
                    default => 'Application '.mb_strtolower($status->label()).' – '.$company->shortName(),
                },
                match ($status) {
                    ApplicationStatus::Interview => $company->company_name.' has invited you to an interview for '.$position->position_title.' on '.$interviewAt?->format('l, d F Y').' at '.$interviewAt?->format('g:i A').'.',
                    ApplicationStatus::Shortlisted => 'Your application for '.$position->position_title.' has been shortlisted. The company may contact you for an interview.',
                    ApplicationStatus::Accepted => 'Congratulations! '.$company->company_name.' accepted your application for '.$position->position_title.'. The company will confirm your placement next.',
                    ApplicationStatus::Rejected => 'Your application for '.$position->position_title.' was not successful this time.',
                    default => 'The status of your application for '.$position->position_title.' changed to '.$status->label().'.',
                },
                'application',
                $application->application_id,
                [
                    'Company' => $company->company_name,
                    'Position' => $position->position_title,
                    'Branch' => $position->branch?->branch_name,
                    'Status' => $status->label(),
                    'Interview date' => $interviewAt?->format('l, d F Y'),
                    'Interview time' => $interviewAt?->format('g:i A'),
                    'Venue / meeting link' => $isInterview ? $application->interview_location : null,
                    'Message from HR' => $request->validated('feedback'),
                    'HR contact' => $company->contact_email,
                ],
                route('student.applications.index').'#application-'.$application->application_id,
            );
        });

        return redirect()->route('company.applications.show', $application)
            ->with('status', 'Decision saved. The student has been notified.');
    }

    private function authorizeApplication(Request $request, Application $application): void
    {
        abort_unless($application->position->company_id === $this->company($request)->company_id, 404);
    }
}
