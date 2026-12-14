<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Models\Application;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\CompanySupervisor;
use App\Models\FacultySupervisor;
use App\Models\InternshipPosition;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\ProgressReport;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * The demo student's LI journey from the Figma Student portal (STU-01…12):
 * documents, applications, placement, logbook, reports, change requests.
 */
class StudentJourneySeeder extends Seeder
{
    public function run(): void
    {
        $student = Student::query()->where('matric_no', 'B032520043')->firstOrFail();
        $folder = "students/{$student->student_id}/documents";

        $resume = $this->document($student, 'resume', 'Resume_Haziq_v3.pdf', "{$folder}/Resume_Haziq_v3.pdf", '2026-11-10');
        $letterNexora = $this->document($student, 'letter', 'Letter_NexoraTech.pdf', "{$folder}/Letter_NexoraTech.pdf", '2026-11-17');
        $letterBankFirst = $this->document($student, 'letter', 'Letter_BankFirst.pdf', "{$folder}/Letter_BankFirst.pdf", '2026-10-05');
        $this->document($student, 'transcript', 'Transcript_Sem4.pdf', "{$folder}/Transcript_Sem4.pdf", '2026-10-01');
        $this->document($student, 'archived', 'Resume_Haziq_v2.pdf', "{$folder}/Resume_Haziq_v2.pdf", '2026-09-20');

        $nexoraApplication = $this->apply($student, 'Nexora Tech Sdn Bhd', 'Software Engineer Intern', ApplicationStatus::Accepted, '2026-10-03', $resume, $letterNexora, 'Welcome aboard! Please confirm placement.');
        $this->apply($student, 'BankFirst Berhad', 'Data Analyst Intern', ApplicationStatus::Pending, '2026-10-05', $resume, $letterBankFirst);
        $this->apply($student, 'Petrodigital Solutions', 'QA Intern', ApplicationStatus::Interview, '2026-10-08', $resume, $letterBankFirst, 'Interview on 25 Nov, 2:00 PM (online).', '2026-11-25 14:00');
        $this->apply($student, 'MySejahtera Labs', 'Backend Intern', ApplicationStatus::Rejected, '2026-10-01', $resume, null, 'Quota for this intake is full.');
        $this->apply($student, 'Kraftwerk Automation', 'Software Intern', ApplicationStatus::Rejected, '2026-10-02', $resume, $letterBankFirst, 'Looking for Mechatronics students.');

        $nexora = $nexoraApplication->position->company;
        $lecturer = FacultySupervisor::query()->where('full_name', 'Dr. Safiza Kamal')->firstOrFail();

        $placement = Placement::create([
            'student_id' => $student->student_id,
            'company_id' => $nexora->company_id,
            'branch_id' => $nexora->branches()->where('is_hq', true)->value('branch_id'),
            'application_id' => $nexoraApplication->application_id,
            'company_sv_id' => CompanySupervisor::query()->where('company_id', $nexora->company_id)->value('company_sv_id'),
            'lecturer_id' => $lecturer->lecturer_id,
            'start_date' => '2026-09-01',
            'end_date' => '2027-02-14',
            'placement_status' => PlacementStatus::Active,
        ]);

        $this->logbook($placement);
        $this->reports($placement);
        $this->changeRequests($placement, $nexora, $lecturer);
        $this->companyRequests($student);

        SupervisorVisit::create([
            'placement_id' => $placement->placement_id,
            'lecturer_id' => $lecturer->lecturer_id,
            'visit_date' => '2026-11-28 10:00',
            'visit_mode' => VisitMode::Online,
            'visit_status' => VisitStatus::Scheduled,
            'meeting_link' => 'https://meet.example.com/abc-defg',
        ]);

        $this->notifications($student->user);
    }

    private function document(Student $student, string $type, string $name, string $path, string $uploadedAt): StudentDocument
    {
        return StudentDocument::forceCreate([
            'student_id' => $student->student_id,
            'document_type' => $type,
            'file_name' => $name,
            'file_path' => $path,
            'uploaded_at' => $uploadedAt,
        ]);
    }

    private function apply(Student $student, string $companyName, string $title, ApplicationStatus $status, string $appliedAt, StudentDocument $resume, ?StudentDocument $letter, ?string $feedback = null, ?string $interviewAt = null): Application
    {
        $position = InternshipPosition::query()
            ->where('position_title', $title)
            ->whereHas('company', fn ($query) => $query->where('company_name', $companyName))
            ->firstOrFail();

        return Application::forceCreate([
            'student_id' => $student->student_id,
            'position_id' => $position->position_id,
            'document_id' => $resume->document_id,
            'letter_id' => $letter?->document_id,
            'applied_date' => $appliedAt,
            'application_status' => $status,
            'company_feedback' => $feedback,
            'interview_date' => $interviewAt,
        ]);
    }

    /**
     * 42 entries: the five latest from the Figma table plus 37 earlier
     * weekdays (34 verified, 1 pending, 2 returned).
     */
    private function logbook(Placement $placement): void
    {
        $latest = [
            ['2026-11-21', 'Deployed staging server using Docker; wrote deployment notes.', 8, LogbookStatus::Submitted, null],
            ['2026-11-20', 'Sprint review meeting.', 6, LogbookStatus::Returned, 'Please add details of the tasks done.'],
            ['2026-11-19', 'Unit testing leave module, fixed 7 bugs.', 8, LogbookStatus::Submitted, null],
            ['2026-11-18', 'Built REST API for leave application module.', 8, LogbookStatus::Verified, 'Good progress.'],
            ['2026-11-17', 'Requirement meeting with HR team; drafted ERD.', 8, LogbookStatus::Verified, null],
        ];

        $tasks = ['Set up local development environment.', 'Code review session with team.', 'Implemented login module.', 'Wrote API documentation.', 'Fixed UI bugs in dashboard.', 'Database migration for HR module.', 'Daily stand-up and pairing session.', 'Integrated payroll API.'];
        $day = CarbonImmutable::parse('2026-11-16');
        $older = [];

        while (count($older) < 37) {
            if ($day->isWeekday()) {
                $older[] = $day;
            }

            $day = $day->subDay();
        }

        foreach ($older as $index => $date) {
            $status = match ($index) {
                3 => LogbookStatus::Submitted,
                5, 9 => LogbookStatus::Returned,
                default => LogbookStatus::Verified,
            };

            $latest[] = [$date->toDateString(), $tasks[$index % count($tasks)], 8, $status, $status === LogbookStatus::Returned ? 'Please describe the outcome of the task.' : null];
        }

        foreach ($latest as [$date, $task, $hours, $status, $comment]) {
            LogbookEntry::create([
                'placement_id' => $placement->placement_id,
                'entry_date' => $date,
                'working_hours' => $hours,
                'tasks_description' => $task,
                'skills_learned' => 'Teamwork and Laravel best practices.',
                'entry_status' => $status,
                'sv_comment' => $comment,
                'submitted_at' => $date.' 18:00',
                'verified_at' => $status === LogbookStatus::Verified ? $date.' 20:00' : null,
            ]);
        }
    }

    private function reports(Placement $placement): void
    {
        foreach ([
            ['Progress Report 1', '2026-10-02', 'Good start. Include more technical detail.', '2026-10-04'],
            ['Progress Report 2', '2026-10-30', 'Well documented. Keep it up.', '2026-10-31'],
        ] as [$title, $submitted, $feedback, $reviewed]) {
            ProgressReport::create([
                'placement_id' => $placement->placement_id,
                'report_title' => $title,
                'file_path' => "reports/{$placement->placement_id}/".str_replace(' ', '', $title).'.pdf',
                'submitted_date' => $submitted,
                'report_status' => ReportStatus::Approved,
                'lecturer_feedback' => $feedback,
                'reviewed_at' => $reviewed,
            ]);
        }
    }

    private function changeRequests(Placement $placement, Company $nexora, FacultySupervisor $lecturer): void
    {
        $previous = PlacementChangeRequest::forceCreate([
            'placement_id' => $placement->placement_id,
            'change_type' => 'company',
            'new_company_id' => Company::query()->where('company_name', 'Petrodigital Solutions')->value('company_id'),
            'justification' => 'Requested to move to a company closer to home.',
            'supporting_document' => "changes/{$placement->placement_id}/Offer_Petrodigital.pdf",
            'effective_date' => '2026-10-01',
            'request_date' => '2026-09-10',
            'request_status' => RequestStatus::Rejected,
        ]);

        ChangeApproval::create([
            'request_id' => $previous->request_id,
            'user_id' => $lecturer->user_id,
            'approver_role' => UserRole::FacultySupervisor->value,
            'decision' => RequestStatus::Rejected,
            'remarks' => 'Please complete at least one month at the current company first.',
            'decided_at' => '2026-09-12',
        ]);

        $current = PlacementChangeRequest::forceCreate([
            'placement_id' => $placement->placement_id,
            'new_company_id' => $nexora->company_id,
            'new_branch_id' => $nexora->branches()->where('is_hq', false)->value('branch_id'),
            'change_type' => 'branch',
            'justification' => 'The company has assigned me to the new IoT project team based at the Johor Bahru branch starting December. The transfer letter from HR is attached.',
            'supporting_document' => "changes/{$placement->placement_id}/Transfer_Letter_Nexora.pdf",
            'effective_date' => '2026-12-01',
            'request_date' => '2026-11-14',
            'request_status' => RequestStatus::Pending,
        ]);

        ChangeApproval::create([
            'request_id' => $current->request_id,
            'user_id' => $lecturer->user_id,
            'approver_role' => UserRole::FacultySupervisor->value,
            'decision' => RequestStatus::Approved,
            'remarks' => 'Approved. Ensure logbook continues at new branch.',
            'decided_at' => '2026-11-15 09:30',
        ]);

        ChangeApproval::create([
            'request_id' => $current->request_id,
            'user_id' => User::query()->where('role', UserRole::Admin)->value('user_id'),
            'approver_role' => UserRole::Admin->value,
            'decision' => RequestStatus::Pending,
        ]);
    }

    private function companyRequests(Student $student): void
    {
        foreach ([
            ['Sinar Robotics Sdn Bhd', 'Robotics & Automation', 'Lot 12, Seksyen 15, 40200 Shah Alam', '2026-11-14', RequestStatus::Pending],
            ['Tech Kelantan Enterprise', 'Software & Cloud Services', 'Kota Bharu, Kelantan', '2026-10-02', RequestStatus::Approved],
        ] as [$name, $industry, $address, $requestedAt, $status]) {
            CompanyRequest::forceCreate([
                'student_id' => $student->student_id,
                'company_name' => $name,
                'ssm_no' => '202301012345',
                'industry' => $industry,
                'address' => $address,
                'contact_person' => 'Pn. Zarina Hassan',
                'contact_email' => 'hr@'.str($name)->before(' ')->lower().'.example.my',
                'contact_no' => '03-5510 2233',
                'reason' => 'The company has offered me an internship.',
                'request_status' => $status,
                'requested_at' => $requestedAt,
                'decided_at' => $status === RequestStatus::Approved ? '2026-10-04' : null,
            ]);
        }
    }

    private function notifications(User $user): void
    {
        foreach ([
            ['Logbook 20 Nov returned', '“Please add details of the tasks done.”', 'logbook_returned', 2],
            ['Progress report 2 reviewed', 'Dr. Safiza left feedback', 'report_reviewed', 24],
            ['Supervisor visit scheduled', 'Online visit · 28 Nov, 10:00 AM', 'visit_scheduled', 48],
        ] as [$title, $message, $type, $hoursAgo]) {
            UserNotification::forceCreate([
                'user_id' => $user->user_id,
                'title' => $title,
                'message' => $message,
                'notif_type' => $type,
                'is_read' => false,
                'created_at' => now()->subHours($hoursAgo),
            ]);
        }
    }
}
