<?php

namespace Database\Seeders;

use App\Enums\PositionStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Models\InternshipPosition;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Companies, branches and internship positions shown in "Find Companies"
 * (Figma STU-03/04). Nexora Tech itself is created by DemoAccountSeeder.
 */
class CompanyDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $nexora = Company::query()->where('company_name', 'Nexora Tech Sdn Bhd')->firstOrFail();
        $nexoraHq = $nexora->branches()->where('is_hq', true)->firstOrFail();
        $nexoraJb = $this->branch($nexora, 'Johor Bahru', 'Menara Nexora JB, Jalan Wong Ah Fook', 'Johor');

        $this->position($nexora, $nexoraHq, 'Software Engineer Intern', 'React, Node.js, SQL', '2026-11-30', allowance: 1000);
        $this->position($nexora, $nexoraHq, 'Data Analyst Intern', 'Python, Power BI', '2026-12-05', allowance: 900);
        $this->position($nexora, $nexoraJb, 'QA Engineer Intern', 'Selenium, Postman', '2026-12-12');
        $this->position($nexora, $nexoraJb, 'UI/UX Design Intern', 'Figma, prototyping', '2026-11-01', PositionStatus::Closed);

        $directory = [
            ['Petrodigital Solutions', 'Oil & Gas Digital', 'Johor Bahru', 'Johor', 'hr@petrodigital.example.my', 1200, [
                ['QA Intern', 'Manual & automated testing', '2026-12-10'],
                ['Software Intern', 'C#, .NET', '2026-12-20'],
            ]],
            ['MySejahtera Labs', 'HealthTech', 'Cyberjaya', 'Selangor', 'careers@mysejahtera.example.my', 900, [
                ['Backend Intern', 'Laravel, MySQL', '2026-12-15'],
                ['Mobile App Intern', 'Flutter', '2026-12-15'],
                ['DevOps Intern', 'Docker, CI/CD', '2027-01-05'],
            ]],
            ['Agrobotik Industries', 'IoT & Agritech', 'Kota Bharu', 'Kelantan', 'hr@agrobotik.example.my', 600, [
                ['IoT Engineer Intern', 'Arduino, MQTT', '2026-12-31'],
            ]],
            ['BankFirst Berhad', 'Banking & FinTech', 'Kuala Lumpur', 'Kuala Lumpur', 'talent@bankfirst.example.my', 1000, [
                ['Data Analyst Intern', 'SQL, Power BI', '2026-12-01'],
                ['Cybersecurity Intern', 'SIEM, networking', '2026-12-08'],
                ['Software Intern', 'Java, Spring', '2026-12-08'],
                ['Business Analyst Intern', 'Process mapping', '2026-12-12'],
                ['IT Support Intern', 'Windows, ITIL', '2026-12-20'],
            ]],
            ['Kraftwerk Automation', 'Manufacturing 4.0', 'Bayan Lepas', 'Penang', 'hr@kraftwerk.example.my', 800, [
                ['Software Intern', 'Python, PLC', '2026-12-18'],
                ['Automation Intern', 'SCADA', '2026-12-18'],
            ]],
        ];

        foreach ($directory as $index => [$name, $industry, $city, $state, $email, $allowance, $positions]) {
            $company = Company::create([
                'company_name' => $name,
                'ssm_no' => sprintf('20120100%04d', $index + 1),
                'industry' => $industry,
                'address' => "{$city}, {$state}",
                'contact_email' => $email,
                'contact_no' => '03-2170 88'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'approval_status' => 'approved',
            ]);

            $branch = $this->branch($company, $city.($state === $city ? '' : ", {$state}"), $city, $state, isHq: true);

            foreach ($positions as [$title, $skills, $deadline]) {
                $this->position($company, $branch, $title, $skills, $deadline, allowance: $allowance);
            }
        }

        // Petrodigital company (HR) and supervisor logins requested by the project owner (own password).
        $petrodigital = Company::query()->where('company_name', 'Petrodigital Solutions')->firstOrFail();
        $petrodigital->update([
            'user_id' => User::factory()->role(UserRole::Company)->create([
                'email' => DemoAccountSeeder::EXTRA_COMPANY_EMAIL,
                'password_hash' => DemoAccountSeeder::EXTRA_COMPANY_PASSWORD,
            ])->user_id,
            'hr_contact_name' => 'Petrodigital HR',
        ]);

        CompanySupervisor::create([
            'user_id' => User::factory()->role(UserRole::CompanySupervisor)->create([
                'email' => DemoAccountSeeder::EXTRA_SUPERVISOR_EMAIL,
                'password_hash' => DemoAccountSeeder::EXTRA_SUPERVISOR_PASSWORD,
            ])->user_id,
            'company_id' => $petrodigital->company_id,
            'full_name' => 'Petrodigital Supervisor',
            'job_title' => 'Engineering Manager',
            'phone_no' => '012-555 0101',
        ]);
    }

    private function branch(Company $company, string $name, string $address, string $state, bool $isHq = false): CompanyBranch
    {
        return CompanyBranch::create([
            'company_id' => $company->company_id,
            'branch_name' => $name,
            'address' => $address,
            'state' => $state,
            'is_hq' => $isHq,
            'branch_status' => 'active',
        ]);
    }

    private function position(Company $company, CompanyBranch $branch, string $title, string $skills, string $deadline, PositionStatus $status = PositionStatus::Open, int $allowance = 800): InternshipPosition
    {
        return InternshipPosition::create([
            'company_id' => $company->company_id,
            'branch_id' => $branch->branch_id,
            'position_title' => $title,
            'description' => "Join our team as a {$title}.",
            'requirements' => $skills,
            'vacancies' => 2,
            'allowance' => $allowance,
            'application_deadline' => $deadline,
            'position_status' => $status,
            'start_date' => '2026-09-01',
            'end_date' => '2027-02-14',
        ]);
    }
}
