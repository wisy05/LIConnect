<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\PositionStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Models\FacultySupervisor;
use App\Models\InternshipPosition;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Nexora Tech's intake from the Figma Company portal (COM-01…08):
 * supervisors, extra branch, applicants, active interns and a transfer
 * waiting for the company's confirmation.
 */
class CompanyIntakeSeeder extends Seeder
{
    private Company $nexora;

    public function run(): void
    {
        $this->nexora = Company::query()->where('company_name', 'Nexora Tech Sdn Bhd')->firstOrFail();
        $hq = $this->nexora->branches()->where('is_hq', true)->firstOrFail();
        $jb = $this->nexora->branches()->where('branch_name', 'Johor Bahru')->firstOrFail();

        CompanyBranch::create([
            'company_id' => $this->nexora->company_id,
            'branch_name' => 'Penang office',
            'address' => 'Bayan Lepas',
            'state' => 'Penang',
            'is_hq' => false,
            'branch_status' => 'inactive',
        ]);

        $farah = CompanySupervisor::query()->where('company_id', $this->nexora->company_id)->firstOrFail();
        $rahman = $this->supervisor('rahman.ali@nexora.example.my', 'Encik Rahman Ali', 'Project Lead');
        $kavitha = $this->supervisor('kavitha@nexora.example.my', 'Kavitha Thangaraj', 'Data Lead');

        InternshipPosition::create([
            'company_id' => $this->nexora->company_id,
            'branch_id' => $hq->branch_id,
            'position_title' => 'DevOps Intern',
            'description' => 'Help the platform team automate deployments.',
            'requirements' => 'Docker, AWS',
            'vacancies' => 1,
            'allowance' => 900,
            'position_status' => PositionStatus::Draft,
        ]);

        $engineer = $this->position('Software Engineer Intern');
        $analyst = $this->position('Data Analyst Intern');
        $qa = $this->position('QA Engineer Intern');

        $this->apply($this->student('Nur Aisyah Binti Kamal', 'B032410111', 'BITS', 3.71), $engineer, ApplicationStatus::Pending, '2026-11-20');
        $this->apply($this->student('Lee Wei Jie', 'B032410145', 'BAXI', 3.45), $analyst, ApplicationStatus::Interview, '2026-11-19', 'Interview on 10 Dec, 10:00 AM (online).', '2026-12-10 10:00');
        $this->apply($this->student('Muhammad Irfan Hakim', 'B032410178', 'BITC', 3.20), $qa, ApplicationStatus::Shortlisted, '2026-11-18');
        $this->apply($this->student('Siti Hajar Rosli', 'B032410190', 'BITD', 3.88), $engineer, ApplicationStatus::Accepted, '2026-11-17', 'Congratulations! We will confirm your placement shortly.');
        $this->apply($this->student('Arjun Nair', 'B032410201', 'BAXI', 2.95), $analyst, ApplicationStatus::Rejected, '2026-11-15', 'We are looking for stronger SQL skills this intake.');
        $this->apply($this->student('Lim Jia Hui', 'B032410222', 'BITS', 3.56), $qa, ApplicationStatus::Accepted, '2026-11-12', 'Welcome aboard!');

        $fadzli = FacultySupervisor::query()->where('full_name', 'Dr. Ahmad Fadzli')->firstOrFail();
        $norhayati = FacultySupervisor::query()->where('full_name', 'Ts. Norhayati Ismail')->firstOrFail();
        $safiza = FacultySupervisor::query()->where('full_name', 'Dr. Safiza Kamal')->firstOrFail();

        $this->intern($this->student('Tan Mei Ling', 'B032410155', 'BAXI', 3.62), $analyst, $hq, $kavitha, $fadzli, PlacementStatus::Active, '2026-09-01', '2027-02-14');
        $this->intern($this->student('Faris Iskandar', 'B032410166', 'BITS', 3.30), $qa, $jb, $rahman, $norhayati, PlacementStatus::Active, '2026-09-01', '2027-02-14');
        $adam = $this->intern($this->student('Adam Rizal', 'B032310110', 'BITC', 3.41), $engineer, $hq, $farah, $safiza, PlacementStatus::Completed, '2026-06-01', '2026-11-30');

        // Adam's earlier branch move, confirmed by the company (shows in History).
        $this->transfer($adam, $this->nexora, $this->nexora->branches()->where('branch_name', 'Penang office')->firstOrFail(), '2026-08-01', RequestStatus::Approved, $safiza);

        // Nur Zulaikha moving from Petrodigital to Nexora JB: approved by the
        // lecturer and the LI admin, now waiting for Nexora's confirmation.
        $petrodigital = Company::query()->where('company_name', 'Petrodigital Solutions')->firstOrFail();
        $zulaikha = $this->intern($this->student('Nur Zulaikha', 'B032410177', 'BITS', 3.50), $petrodigital->positions()->firstOrFail(), $petrodigital->branches()->firstOrFail(), null, $norhayati, PlacementStatus::Active, '2026-09-01', '2027-02-14');
        $this->transfer($zulaikha, $this->nexora, $jb, '2026-11-18', RequestStatus::Pending, $norhayati);

        // A company invited by the LI admin that has not activated its HR account yet.
        $sinarHr = User::factory()->role(UserRole::Company)->create([
            'email' => 'hr@sinarrobotics.example.my',
            'account_status' => AccountStatus::Invited,
        ]);
        Company::create([
            'user_id' => $sinarHr->user_id,
            'company_name' => 'Sinar Robotics Sdn Bhd',
            'ssm_no' => '202301012345',
            'industry' => 'Robotics & Automation',
            'address' => 'Lot 12, Seksyen 15, 40200 Shah Alam',
            'contact_email' => 'hr@sinarrobotics.example.my',
            'contact_no' => '03-5510 2233',
            'approval_status' => 'approved',
            'hr_contact_name' => 'Pn. Zarina Hassan',
        ]);
    }

    private function supervisor(string $email, string $name, string $title): CompanySupervisor
    {
        return CompanySupervisor::create([
            'user_id' => User::factory()->role(UserRole::CompanySupervisor)->create(['email' => $email, 'password_hash' => DemoAccountSeeder::PASSWORD])->user_id,
            'company_id' => $this->nexora->company_id,
            'full_name' => $name,
            'job_title' => $title,
            'phone_no' => '012-'.random_int(100, 999).' '.random_int(1000, 9999),
        ]);
    }

    private function position(string $title): InternshipPosition
    {
        return $this->nexora->positions()->where('position_title', $title)->firstOrFail();
    }

    private function student(string $name, string $matric, string $programme, float $cgpa): Student
    {
        return Student::create([
            'user_id' => User::factory()->role(UserRole::Student)->create(['email' => strtolower($matric).'@student.utem.edu.my', 'password_hash' => DemoAccountSeeder::STUDENT_PASSWORD])->user_id,
            'matric_no' => $matric,
            'full_name' => $name,
            'programme' => $programme,
            'phone_no' => '012-998 '.substr($matric, -4),
            'cgpa' => $cgpa,
            'session' => '2026/2027-1',
        ]);
    }

    private function apply(Student $student, InternshipPosition $position, ApplicationStatus $status, string $appliedAt, ?string $feedback = null, ?string $interviewAt = null): Application
    {
        $folder = "students/{$student->student_id}/documents";
        $resume = $student->documents()->forceCreate(['student_id' => $student->student_id, 'document_type' => 'resume', 'file_name' => 'Resume_'.str($student->full_name)->before(' ').'.pdf', 'file_path' => "{$folder}/resume.pdf", 'uploaded_at' => $appliedAt]);
        $letter = $student->documents()->forceCreate(['student_id' => $student->student_id, 'document_type' => 'letter', 'file_name' => 'Application_Letter_'.str($position->company->shortName())->studly().'.pdf', 'file_path' => "{$folder}/letter.pdf", 'uploaded_at' => $appliedAt]);

        return Application::forceCreate([
            'student_id' => $student->student_id,
            'position_id' => $position->position_id,
            'document_id' => $resume->document_id,
            'letter_id' => $letter->document_id,
            'applied_date' => $appliedAt,
            'application_status' => $status,
            'company_feedback' => $feedback,
            'message_to_company' => 'I am interested in this role and would love to learn from your team.',
            'interview_date' => $interviewAt,
        ]);
    }

    private function intern(Student $student, InternshipPosition $position, CompanyBranch $branch, ?CompanySupervisor $supervisor, FacultySupervisor $lecturer, PlacementStatus $status, string $start, string $end): Placement
    {
        $application = $this->apply($student, $position, ApplicationStatus::Accepted, '2026-08-01');

        return Placement::create([
            'student_id' => $student->student_id,
            'company_id' => $position->company_id,
            'branch_id' => $branch->branch_id,
            'application_id' => $application->application_id,
            'company_sv_id' => $supervisor?->company_sv_id,
            'lecturer_id' => $lecturer->lecturer_id,
            'start_date' => $start,
            'end_date' => $end,
            'placement_status' => $status,
        ]);
    }

    /**
     * A branch/company change with lecturer + admin approvals and the
     * company step in the given state.
     */
    private function transfer(Placement $placement, Company $company, CompanyBranch $branch, string $requestedAt, RequestStatus $companyDecision, FacultySupervisor $lecturer): PlacementChangeRequest
    {
        $request = PlacementChangeRequest::forceCreate([
            'placement_id' => $placement->placement_id,
            'new_company_id' => $company->company_id,
            'new_branch_id' => $branch->branch_id,
            'change_type' => $company->company_id === $placement->company_id ? 'branch' : 'company',
            'justification' => 'Assigned to a new project team at the '.$branch->branch_name.' location.',
            'supporting_document' => "changes/{$placement->placement_id}/Transfer_Letter.pdf",
            'effective_date' => date('Y-m-d', strtotime($requestedAt.' +2 weeks')),
            'request_date' => $requestedAt,
            'request_status' => $companyDecision === RequestStatus::Pending ? RequestStatus::Pending : $companyDecision,
        ]);

        $steps = [
            [UserRole::FacultySupervisor, $lecturer->user_id, RequestStatus::Approved, '+1 day'],
            [UserRole::Admin, User::query()->where('role', UserRole::Admin)->value('user_id'), RequestStatus::Approved, '+3 days'],
            [UserRole::Company, $company->user_id, $companyDecision, '+5 days'],
        ];

        foreach ($steps as [$role, $userId, $decision, $offset]) {
            ChangeApproval::create([
                'request_id' => $request->request_id,
                'user_id' => $userId,
                'approver_role' => $role->value,
                'decision' => $decision,
                'remarks' => $decision === RequestStatus::Approved ? 'Approved.' : null,
                'decided_at' => $decision === RequestStatus::Pending ? null : date('Y-m-d H:i', strtotime($requestedAt.' '.$offset)),
            ]);
        }

        return $request;
    }
}
