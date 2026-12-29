<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\ClaimStatus;
use App\Enums\PlacementStatus;
use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Models\Application;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\ExpenseClaim;
use App\Models\FacultySupervisor;
use App\Models\InternshipPosition;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\ProgressReport;
use App\Models\Student;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Support\ClaimPolicy;
use Illuminate\Database\Seeder;

/**
 * Dr. Safiza Kamal's caseload from the Figma Lecturer portal (LEC-01…08):
 * students across states, progress reports, a change request to decide,
 * supervision visits and expense claims in every status.
 */
class LecturerCaseloadSeeder extends Seeder
{
    /**
     * Borneo Digital's HR login.
     */
    public const BORNEO_HR_EMAIL = 'hr@borneodigital.example.my';

    public const BORNEO_HR_PASSWORD = 'abcd1234';

    private FacultySupervisor $lecturer;

    public function run(): void
    {
        $this->lecturer = FacultySupervisor::query()->where('full_name', 'Dr. Safiza Kamal')->firstOrFail();

        $kraftwerk = Company::query()->where('company_name', 'Kraftwerk Automation')->firstOrFail();
        $kulim = CompanyBranch::create(['company_id' => $kraftwerk->company_id, 'branch_name' => 'Kulim Hi-Tech, Kedah', 'address' => 'Kulim Hi-Tech Park', 'state' => 'Kedah', 'is_hq' => false, 'branch_status' => 'active']);
        $borneoHr = User::factory()->role(UserRole::Company)->create(['email' => self::BORNEO_HR_EMAIL, 'password_hash' => self::BORNEO_HR_PASSWORD]);
        $borneo = Company::create(['user_id' => $borneoHr->user_id, 'company_name' => 'Borneo Digital Sdn Bhd', 'ssm_no' => '201801077777', 'industry' => 'Software & Cloud Services', 'address' => 'Kota Kinabalu, Sabah', 'contact_email' => 'hr@borneodigital.example.my', 'approval_status' => 'approved']);
        CompanyBranch::create(['company_id' => $borneo->company_id, 'branch_name' => 'Kota Kinabalu', 'address' => 'Kota Kinabalu', 'state' => 'Sabah', 'is_hq' => true, 'branch_status' => 'active']);
        $borneo->positions()->create(['branch_id' => $borneo->headquarters->branch_id, 'position_title' => 'Software Intern', 'requirements' => 'PHP', 'vacancies' => 1, 'position_status' => 'closed']);
        $borneo->positions()->create([
            'branch_id' => $borneo->headquarters->branch_id,
            'position_title' => 'Web Developer Intern',
            'description' => 'Build and maintain web applications for tourism and logistics clients in Sabah.',
            'requirements' => 'PHP, Laravel, JavaScript, MySQL',
            'vacancies' => 2,
            'allowance' => 1000,
            'application_deadline' => '2027-02-15',
            'position_status' => 'open',
            'start_date' => '2027-03-01',
            'end_date' => '2027-08-13',
        ]);

        $aina = $this->place('Aina Sofea', 'B032410321', 'BAXI', 'Agrobotik Industries', 'IoT Engineer Intern', '2026-09-01', '2027-02-14');
        $ravi = $this->place('Ravi Kumar', 'B032410298', 'BITC', 'Kraftwerk Automation', 'Software Intern', '2026-09-01', '2027-02-14');
        $iman = $this->place('Nur Iman', 'B032410333', 'BITS', 'BankFirst Berhad', 'Software Intern', '2026-09-01', '2027-02-14');
        $aminah = $this->place('Siti Aminah', 'B032410344', 'BITS', 'Petrodigital Solutions', 'Software Intern', '2026-09-01', '2027-02-14');
        $ali = $this->place('Ali Imran', 'B032410355', 'BITC', 'Borneo Digital Sdn Bhd', 'Software Intern', '2026-06-01', '2026-11-30', PlacementStatus::Completed);

        foreach ([[$aina, '2026-11-20'], [$ravi, '2026-11-18'], [$iman, '2026-11-21']] as [$placement, $thirdReportOn]) {
            $this->report($placement, 'Progress Report 1', '2026-10-02', ReportStatus::Approved, 'Good start.');
            $this->report($placement, 'Progress Report 2', '2026-10-30', ReportStatus::Approved, 'Well documented.');
            $this->report($placement, 'Progress Report 3', $thirdReportOn, ReportStatus::Submitted);
        }

        // Change requests: one waiting for this lecturer, one already rejected.
        $pending = PlacementChangeRequest::forceCreate([
            'placement_id' => $ravi->placement_id,
            'new_company_id' => $kraftwerk->company_id,
            'new_branch_id' => $kulim->branch_id,
            'change_type' => 'branch',
            'justification' => 'The automation project I am assigned to has moved to the Kulim plant. My supervisor and team are relocating together.',
            'supporting_document' => "changes/{$ravi->placement_id}/Kraftwerk_TransferLetter.pdf",
            'effective_date' => '2026-12-14',
            'request_date' => '2026-11-20',
            'request_status' => RequestStatus::Pending,
        ]);
        ChangeApproval::create(['request_id' => $pending->request_id, 'user_id' => $this->lecturer->user_id, 'approver_role' => UserRole::FacultySupervisor->value, 'decision' => RequestStatus::Pending]);

        $petrodigital = Company::query()->where('company_name', 'Petrodigital Solutions')->firstOrFail();
        $rejected = PlacementChangeRequest::forceCreate([
            'placement_id' => $iman->placement_id,
            'new_company_id' => $petrodigital->company_id,
            'new_branch_id' => $petrodigital->headquarters->branch_id,
            'change_type' => 'company',
            'justification' => 'Family moved to Johor Bahru.',
            'supporting_document' => "changes/{$iman->placement_id}/Offer_Petrodigital.pdf",
            'effective_date' => '2026-10-15',
            'request_date' => '2026-10-02',
            'request_status' => RequestStatus::Rejected,
        ]);
        ChangeApproval::create(['request_id' => $rejected->request_id, 'user_id' => $this->lecturer->user_id, 'approver_role' => UserRole::FacultySupervisor->value, 'decision' => RequestStatus::Rejected, 'remarks' => 'Please complete the first half of the internship first.', 'decided_at' => '2026-10-04']);

        // Visits and claims.
        $haziq = Placement::query()->whereHas('student', fn ($query) => $query->where('matric_no', 'B032520043'))->firstOrFail();
        $adam = Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', 'Adam Rizal'))->firstOrFail();

        $this->visit($aina, '2026-11-28 10:00', VisitMode::Online, VisitStatus::Scheduled);
        $this->visit($haziq, '2026-12-03 14:30', VisitMode::Physical, VisitStatus::Scheduled);
        $this->visit($haziq, '2026-10-10 10:00', VisitMode::Online, VisitStatus::Completed);

        $this->claim($this->visit($ravi, '2026-11-12 10:00', VisitMode::Physical, VisitStatus::Completed), '2026-11-13', ClaimStatus::Pending, [
            ['toll', 'Ayer Keroh ⇄ Juru', 74.40, 'toll_receipt.pdf'],
            ['meals', 'Lunch allowance', 30.00, 'meal_receipt.jpg'],
            ['parking', 'Bayan Lepas', 49.60, 'parking.jpg'],
        ]);
        $this->claim($this->visit($aminah, '2026-10-30 10:00', VisitMode::Physical, VisitStatus::Completed), '2026-11-01', ClaimStatus::Approved, [
            ['toll', 'Ayer Keroh ⇄ Skudai', 41.00, 'toll.pdf'],
            ['meals', 'Lunch', 38.00, 'meal.jpg'],
        ], expected: '2026-12-05', remarks: 'Receipts verified.');
        $this->claim($this->visit($iman, '2026-10-20 10:00', VisitMode::Physical, VisitStatus::Completed), '2026-10-21', ClaimStatus::Paid, [
            ['toll', 'Ayer Keroh ⇄ Sg Besi', 15.00, 'toll.pdf'],
            ['parking', 'Menara BankFirst', 60.00, 'parking.jpg'],
        ], expected: '2026-11-10', paid: '2026-11-08', reference: 'PV-2026-11-0301');
        $this->claim($this->visit($adam, '2026-08-15 10:00', VisitMode::Physical, VisitStatus::Completed), '2026-08-16', ClaimStatus::Paid, [
            ['toll', 'Ayer Keroh ⇄ Sg Besi', 15.00, 'toll.pdf'],
            ['meals', 'Lunch', 30.00, 'meal.jpg'],
            ['parking', 'KL', 150.00, 'parking.jpg'],
        ], expected: '2026-09-05', paid: '2026-09-04', reference: 'PV-2026-09-0112');
        $this->claim($this->visit($ali, '2026-07-02 10:00', VisitMode::Physical, VisitStatus::Completed), '2026-07-04', ClaimStatus::Rejected, [
            ['other', 'Flight KUL ⇄ BKI', 650.00, 'flight.pdf'],
        ], remarks: 'Exceeds the RM 600 limit per visit. Sabah should be an online visit.', includeMileage: false);
    }

    private function place(string $name, string $matric, string $programme, string $companyName, string $positionTitle, string $start, string $end, PlacementStatus $status = PlacementStatus::Active): Placement
    {
        $student = Student::create([
            'user_id' => User::factory()->role(UserRole::Student)->create(['email' => strtolower($matric).'@student.utem.edu.my', 'password_hash' => DemoAccountSeeder::STUDENT_PASSWORD])->user_id,
            'matric_no' => $matric,
            'full_name' => $name,
            'programme' => $programme,
            'cgpa' => 3.4,
            'session' => '2026/2027-1',
        ]);

        $position = InternshipPosition::query()
            ->where('position_title', $positionTitle)
            ->whereHas('company', fn ($query) => $query->where('company_name', $companyName))
            ->firstOrFail();

        $application = Application::forceCreate([
            'student_id' => $student->student_id,
            'position_id' => $position->position_id,
            'applied_date' => date('Y-m-d', strtotime($start.' -2 months')),
            'application_status' => ApplicationStatus::Accepted,
        ]);

        return Placement::create([
            'student_id' => $student->student_id,
            'company_id' => $position->company_id,
            'branch_id' => $position->branch_id,
            'application_id' => $application->application_id,
            'lecturer_id' => $this->lecturer->lecturer_id,
            'start_date' => $start,
            'end_date' => $end,
            'placement_status' => $status,
        ]);
    }

    private function report(Placement $placement, string $title, string $submittedOn, ReportStatus $status, ?string $feedback = null): void
    {
        ProgressReport::create([
            'placement_id' => $placement->placement_id,
            'report_title' => $title,
            'file_path' => "reports/{$placement->placement_id}/".str_replace(' ', '', $title).'.pdf',
            'student_notes' => null,
            'submitted_date' => $submittedOn,
            'report_status' => $status,
            'lecturer_feedback' => $feedback,
            'reviewed_at' => $status === ReportStatus::Submitted ? null : date('Y-m-d', strtotime($submittedOn.' +2 days')),
        ]);
    }

    private function visit(Placement $placement, string $at, VisitMode $mode, VisitStatus $status): SupervisorVisit
    {
        return SupervisorVisit::create([
            'placement_id' => $placement->placement_id,
            'lecturer_id' => $this->lecturer->lecturer_id,
            'visit_date' => $at,
            'visit_mode' => $mode,
            'visit_status' => $status,
            'meeting_link' => $mode === VisitMode::Online ? 'https://meet.example.com/abc-defg' : null,
            'distance_km' => $mode === VisitMode::Physical ? ClaimPolicy::returnDistanceKm($placement->branch?->state) : null,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float, 3: string}>  $items
     */
    private function claim(SupervisorVisit $visit, string $submittedOn, ClaimStatus $status, array $items, ?string $expected = null, ?string $paid = null, ?string $reference = null, ?string $remarks = null, bool $includeMileage = true): void
    {
        $claim = ExpenseClaim::forceCreate([
            'visit_id' => $visit->visit_id,
            'claim_amount' => 0,
            'submitted_date' => $submittedOn,
            'claim_status' => $status,
            'expected_payment_date' => $expected,
            'payment_date' => $paid,
            'payment_reference' => $reference,
            'decided_at' => $status === ClaimStatus::Pending ? null : date('Y-m-d H:i', strtotime($submittedOn.' +3 days 10:00')),
            'admin_remarks' => $remarks,
        ]);

        if ($includeMileage && $visit->distance_km) {
            $claim->items()->create(['item_type' => 'mileage', 'description' => (int) $visit->distance_km.' km × RM '.number_format(ClaimPolicy::MILEAGE_RATE, 2), 'amount' => ClaimPolicy::mileage((float) $visit->distance_km)]);
        }

        foreach ($items as [$type, $description, $amount, $receipt]) {
            $claim->items()->create(['item_type' => $type, 'description' => $description, 'amount' => $amount, 'receipt_path' => "claims/{$claim->claim_id}/{$receipt}"]);
        }

        $claim->update(['claim_amount' => $claim->items()->sum('amount')]);
    }
}
