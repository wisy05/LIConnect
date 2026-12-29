<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ClaimStatus;
use App\Enums\PlacementStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Models\Application;
use App\Models\CompanyRequest;
use App\Models\CompanySupervisor;
use App\Models\ExpenseClaim;
use App\Models\FacultySupervisor;
use App\Models\InternshipPosition;
use App\Models\Placement;
use App\Models\Student;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Database\Seeder;

/**
 * Work waiting for the LI administrator (ADM-01…10): placements to approve,
 * students without a faculty supervisor, company requests from students,
 * claims from other lecturers and a suspended account.
 */
class AdminQueueSeeder extends Seeder
{
    public function run(): void
    {
        $fadzli = FacultySupervisor::query()->where('full_name', 'Dr. Ahmad Fadzli')->firstOrFail();
        $norhayati = FacultySupervisor::query()->where('full_name', 'Ts. Norhayati Ismail')->firstOrFail();

        // Placements confirmed by companies, waiting for admin approval.
        $this->pendingPlacement('Ahmad Farhan', 'B032410401', 'BITC', 6, $fadzli);
        $this->pendingPlacement('Chong Mei Yee', 'B032410402', 'BAXI', 11);
        $this->pendingPlacement('Aiman Zaki', 'B032410403', 'BMKV', 17);

        // Suspended account.
        $this->student('Arif Danial', 'B032310077', 'BITS', AccountStatus::Suspended);

        // Company requests from students.
        foreach ([
            ['Aina Sofea', 'Kopi Digital Enterprise', '002998877-W', 'E-commerce', 'Jalan Sultan Yahya Petra, Kota Bharu, Kelantan', 'hr@kopidigital.example.my', '2026-11-12', RequestStatus::Pending, null],
            ['Ali Imran', 'Borneo GeoSpatial', '201801009988', 'GIS & Mapping', 'Lorong Api-Api, Kota Kinabalu, Sabah', 'hr@borneogeo.example.my', '2026-11-10', RequestStatus::Pending, null],
            ['Nur Iman', 'MelakaSoft Solutions', '201501004321', 'Software & Cloud Services', 'MITC, Ayer Keroh, Melaka', 'hr@melakasoft.example.my', '2026-11-08', RequestStatus::Pending, null],
            ['Lee Wei Jie', 'QuickX Trading', '12345', 'Other', 'Jalan Sultan Idris Shah, Ipoh, Perak', 'admin@quickx.example.my', '2026-10-02', RequestStatus::Rejected, 'SSM number not found and the company does not offer an internship programme.'],
        ] as [$studentName, $company, $ssm, $industry, $address, $email, $requestedAt, $status, $remarks]) {
            CompanyRequest::forceCreate([
                'student_id' => Student::query()->where('full_name', $studentName)->value('student_id'),
                'company_name' => $company,
                'ssm_no' => $ssm,
                'industry' => $industry,
                'address' => $address,
                'contact_person' => 'HR Department',
                'contact_email' => $email,
                'contact_no' => '06-231 4455',
                'reason' => 'The company has offered me an internship that matches my programme.',
                'supporting_doc_path' => 'company-requests/Offer_Letter_'.str($company)->before(' ').'.pdf',
                'request_status' => $status,
                'admin_remarks' => $remarks,
                'requested_at' => $requestedAt,
                'decided_at' => $status === RequestStatus::Pending ? null : '2026-10-04',
                'user_id' => $status === RequestStatus::Pending ? null : User::query()->where('role', UserRole::Admin)->value('user_id'),
            ]);
        }

        // Claims from other lecturers.
        $tan = Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', 'Tan Mei Ling'))->firstOrFail();
        $faris = Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', 'Faris Iskandar'))->firstOrFail();

        $this->claim($tan, $fadzli, '2026-11-18', '2026-11-19', ClaimStatus::Pending, [['parking', 'Menara Nexora', 45.00]]);
        $this->claim($faris, $norhayati, '2026-11-16', '2026-11-17', ClaimStatus::Pending, [['toll', 'Ayer Keroh ⇄ Skudai', 41.00], ['meals', 'Lunch', 30.00], ['accommodation', 'Hotel (1 night)', 120.00]]);
        $this->claim($tan, $fadzli, '2026-10-20', '2026-10-21', ClaimStatus::Approved, [['meals', 'Lunch', 25.00]], expected: '2026-11-20');

        foreach (User::query()->where('role', UserRole::Admin)->pluck('user_id') as $adminId) {
            UserNotification::forceCreate(['user_id' => $adminId, 'title' => 'Placement change PCR-2026-002 approved by lecturer', 'message' => 'Muhammad Haziq Darwisy · KL → JB', 'notif_type' => 'change_request', 'is_read' => false, 'created_at' => '2026-11-15 09:30']);
            UserNotification::forceCreate(['user_id' => $adminId, 'title' => 'New company request: Sinar Robotics Sdn Bhd', 'message' => 'Requested by Muhammad Haziq Darwisy', 'notif_type' => 'company_request', 'is_read' => false, 'created_at' => '2026-11-14 15:00']);
            UserNotification::forceCreate(['user_id' => $adminId, 'title' => 'Expense claim CLM-001 submitted', 'message' => 'Dr. Safiza Kamal · RM 420.00', 'notif_type' => 'claim', 'is_read' => false, 'created_at' => '2026-11-13 11:00']);
        }
    }

    private function student(string $name, string $matric, string $programme, AccountStatus $status = AccountStatus::Active): Student
    {
        return Student::create([
            'user_id' => User::factory()->role(UserRole::Student)->create([
                'email' => strtolower($matric).'@student.utem.edu.my',
                'password_hash' => DemoAccountSeeder::STUDENT_PASSWORD,
                'account_status' => $status,
            ])->user_id,
            'matric_no' => $matric,
            'full_name' => $name,
            'programme' => $programme,
            'cgpa' => 3.3,
            'session' => '2026/2027-2',
        ]);
    }

    private function pendingPlacement(string $name, string $matric, string $programme, int $positionId, ?FacultySupervisor $lecturer = null): void
    {
        $student = $this->student($name, $matric, $programme);
        $position = InternshipPosition::query()->findOrFail($positionId);

        $application = Application::forceCreate([
            'student_id' => $student->student_id,
            'position_id' => $position->position_id,
            'applied_date' => '2026-11-05',
            'application_status' => ApplicationStatus::Accepted,
        ]);

        Placement::create([
            'student_id' => $student->student_id,
            'company_id' => $position->company_id,
            'branch_id' => $position->branch_id,
            'application_id' => $application->application_id,
            'company_sv_id' => CompanySupervisor::query()->where('company_id', $position->company_id)->value('company_sv_id'),
            'lecturer_id' => $lecturer?->lecturer_id,
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'placement_status' => PlacementStatus::Pending,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float}>  $items
     */
    private function claim(Placement $placement, FacultySupervisor $lecturer, string $visitedOn, string $submittedOn, ClaimStatus $status, array $items, ?string $expected = null): void
    {
        $visit = SupervisorVisit::create([
            'placement_id' => $placement->placement_id,
            'lecturer_id' => $lecturer->lecturer_id,
            'visit_date' => $visitedOn.' 10:00',
            'visit_mode' => VisitMode::Physical,
            'visit_status' => VisitStatus::Completed,
            'distance_km' => ClaimPolicy::returnDistanceKm($placement->branch?->state),
        ]);

        $claim = ExpenseClaim::forceCreate([
            'visit_id' => $visit->visit_id,
            'claim_amount' => 0,
            'submitted_date' => $submittedOn,
            'claim_status' => $status,
            'expected_payment_date' => $expected,
            'decided_at' => $status === ClaimStatus::Pending ? null : date('Y-m-d', strtotime($submittedOn.' +2 days')),
        ]);

        $claim->items()->create(['item_type' => 'mileage', 'description' => (int) $visit->distance_km.' km × RM '.number_format(ClaimPolicy::MILEAGE_RATE, 2), 'amount' => ClaimPolicy::mileage((float) $visit->distance_km)]);

        foreach ($items as [$type, $description, $amount]) {
            $claim->items()->create(['item_type' => $type, 'description' => $description, 'amount' => $amount, 'receipt_path' => "claims/{$claim->claim_id}/{$type}.pdf"]);
        }

        $claim->update(['claim_amount' => $claim->items()->sum('amount')]);
    }
}
