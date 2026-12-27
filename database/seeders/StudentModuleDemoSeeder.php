<?php

namespace Database\Seeders;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\ChangeApproval;
use App\Models\CompanyBranch;
use App\Models\CompanyRequest;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Tops up the Student module tables that had fewer than 10 rows
 * (COMPANY_REQUEST and PLACEMENT_CHANGE_REQUEST) for the module demo.
 * Only adds rows; safe to run again.
 */
class StudentModuleDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (CompanyRequest::query()->where('company_name', 'Cyberjaya Data Labs Sdn Bhd')->exists()) {
            return;
        }

        $adminId = User::query()->where('role', UserRole::Admin)->value('user_id');

        $this->companyRequests($adminId);
        $this->changeRequests();
    }

    private function companyRequests(?int $adminId): void
    {
        foreach ([
            ['B032410111', 'Cyberjaya Data Labs Sdn Bhd', '201901023456', 'Data & Analytics', 'Persiaran Multimedia, 63000 Cyberjaya, Selangor', 'Encik Hafiz Rahman', '2026-12-18', RequestStatus::Pending, null],
            ['B032410178', 'Penang Silicon Works', '201201045678', 'Semiconductor', 'Bayan Lepas FIZ, 11900 Pulau Pinang', 'Ms. Ooi Siew Lan', '2026-12-15', RequestStatus::Pending, null],
            ['B032410190', 'Kuantan Smart Port Sdn Bhd', '201701056789', 'Logistics & Maritime', 'Jalan Pelabuhan, 26080 Kuantan, Pahang', 'Puan Rohana Ismail', '2026-11-28', RequestStatus::Approved, 'SSM verified. Company added to the directory.'],
            ['B032410201', 'Ipoh Creative Studio', '202001067890', 'Multimedia & Design', 'Jalan Sultan Iskandar, 30000 Ipoh, Perak', 'Mr. Kevin Tan', '2026-11-20', RequestStatus::Rejected, 'The company has fewer than 5 employees and no supervisor for interns.'],
            ['B032410222', 'Seremban Fintech Hub', '202101078901', 'Finance & Banking', 'Jalan Dato Bandar Tunggal, 70000 Seremban', 'Cik Nur Farhana', '2026-12-10', RequestStatus::Pending, null],
        ] as [$matric, $company, $ssm, $industry, $address, $contact, $requestedAt, $status, $remarks]) {
            $studentId = Student::query()->where('matric_no', $matric)->value('student_id');

            if ($studentId === null) {
                continue;
            }

            CompanyRequest::forceCreate([
                'student_id' => $studentId,
                'company_name' => $company,
                'ssm_no' => $ssm,
                'industry' => $industry,
                'address' => $address,
                'contact_person' => $contact,
                'contact_email' => 'hr@'.str($company)->before(' ')->lower().'.example.my',
                'contact_no' => '03-8800 '.random_int(1000, 9999),
                'reason' => 'The company has offered me an internship that matches my programme.',
                'supporting_doc_path' => 'company-requests/Offer_Letter_'.str($company)->before(' ').'.pdf',
                'request_status' => $status,
                'admin_remarks' => $remarks,
                'requested_at' => $requestedAt,
                'decided_at' => $status === RequestStatus::Pending ? null : '2026-12-01',
                'user_id' => $status === RequestStatus::Pending ? null : $adminId,
            ]);
        }
    }

    private function changeRequests(): void
    {
        foreach ([
            ['B032410155', 'branch', 'My team is moving to the branch office to support a new client project.', '2027-01-05', '2026-12-16', RequestStatus::Pending, null],
            ['B032410166', 'branch', 'The company asked me to join the operations team at headquarters.', '2027-01-12', '2026-12-14', RequestStatus::Pending, null],
            ['B032410344', 'company', 'The current company has paused its intern programme for the project I was assigned to.', '2026-12-01', '2026-11-18', RequestStatus::Rejected, 'Discuss a new project scope with your company supervisor before requesting a transfer.'],
            ['B032620101', 'branch', 'Requested to move closer to my family home for the second half of the internship.', '2026-12-01', '2026-11-10', RequestStatus::Rejected, 'Please complete the current project first.'],
            ['B032410321', 'company', 'Received an offer with a better match to my agriculture technology programme.', '2027-01-04', '2026-12-20', RequestStatus::Pending, null],
        ] as [$matric, $changeType, $justification, $effectiveDate, $requestDate, $status, $remarks]) {
            $placement = Placement::query()
                ->whereIn('student_id', Student::query()->where('matric_no', $matric)->select('student_id'))
                ->with('lecturer')
                ->first();

            if ($placement === null) {
                continue;
            }

            $newBranch = $changeType === 'branch'
                ? CompanyBranch::query()->where('company_id', $placement->company_id)->where('branch_id', '!=', $placement->branch_id)->first()
                : CompanyBranch::query()->where('company_id', '!=', $placement->company_id)->where('is_hq', true)->first();

            $request = PlacementChangeRequest::forceCreate([
                'placement_id' => $placement->placement_id,
                'change_type' => $newBranch === null ? 'branch' : $changeType,
                'new_company_id' => $newBranch?->company_id ?? $placement->company_id,
                'new_branch_id' => $newBranch?->branch_id,
                'justification' => $justification,
                'supporting_document' => "changes/{$placement->placement_id}/Supporting_Letter.pdf",
                'effective_date' => $effectiveDate,
                'request_date' => $requestDate,
                'request_status' => $status,
            ]);

            if ($placement->lecturer !== null) {
                ChangeApproval::create([
                    'request_id' => $request->request_id,
                    'user_id' => $placement->lecturer->user_id,
                    'approver_role' => UserRole::FacultySupervisor->value,
                    'decision' => $status,
                    'remarks' => $remarks,
                    'decided_at' => $status === RequestStatus::Pending ? null : '2026-11-20',
                ]);
            }
        }
    }
}
