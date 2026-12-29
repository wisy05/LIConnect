<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\InternshipPosition;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ten Johor and Selangor companies, each with one open internship position.
 * Missing companies are created with a company login (password "abcd1234")
 * and an HQ branch; a company that already has the position is skipped.
 *
 * php artisan db:seed --class=CompanyPositionSeeder
 */
class CompanyPositionSeeder extends Seeder
{
    public const PASSWORD = 'abcd1234';

    /**
     * @var list<array{company: string, ssm: string, state: string, email: string, title: string, description: string, requirements: string, allowance: int}>
     */
    public const POSITIONS = [
        ['company' => 'Maju Digital Sdn Bhd', 'ssm' => 'TEST-0001', 'state' => 'Johor', 'email' => 'hr@test.com', 'title' => 'Software Developer Intern', 'description' => 'Build internal web modules for the sales team.', 'requirements' => 'PHP, Laravel, MySQL', 'allowance' => 1000],
        ['company' => 'Selatan Tech Sdn Bhd', 'ssm' => 'TEST-0002', 'state' => 'Johor', 'email' => 'hr2@test.com', 'title' => 'Mobile App Developer Intern', 'description' => 'Develop features for the company Flutter app.', 'requirements' => 'Flutter, Dart, REST API', 'allowance' => 1100],
        ['company' => 'Iskandar Software Sdn Bhd', 'ssm' => 'TEST-0003', 'state' => 'Johor', 'email' => 'hr3@test.com', 'title' => 'Backend Developer Intern', 'description' => 'Maintain APIs for the logistics tracking system.', 'requirements' => 'Node.js, SQL, Git', 'allowance' => 1000],
        ['company' => 'Skudai Systems Sdn Bhd', 'ssm' => 'TEST-0004', 'state' => 'Johor', 'email' => 'hr4@test.com', 'title' => 'Network & Systems Intern', 'description' => 'Support server and network maintenance at the Skudai office.', 'requirements' => 'Networking basics, Linux', 'allowance' => 900],
        ['company' => 'Johor Data Sdn Bhd', 'ssm' => 'TEST-0005', 'state' => 'Johor', 'email' => 'hr5@test.com', 'title' => 'Data Analyst Intern', 'description' => 'Prepare dashboards and reports from company sales data.', 'requirements' => 'SQL, Excel, Power BI', 'allowance' => 1000],
        ['company' => 'Cyber Bistari Sdn Bhd', 'ssm' => 'TEST-0006', 'state' => 'Selangor', 'email' => 'hr6@test.com', 'title' => 'Cybersecurity Intern', 'description' => 'Assist in vulnerability scanning and security awareness training.', 'requirements' => 'Networking, Linux, basic security', 'allowance' => 1200],
        ['company' => 'Shah Alam Tech Sdn Bhd', 'ssm' => 'TEST-0007', 'state' => 'Selangor', 'email' => 'hr7@test.com', 'title' => 'UI/UX Design Intern', 'description' => 'Design screens and prototypes for client web projects.', 'requirements' => 'Figma, HTML, CSS', 'allowance' => 900],
        ['company' => 'Petaling Software Sdn Bhd', 'ssm' => 'TEST-0008', 'state' => 'Selangor', 'email' => 'hr8@test.com', 'title' => 'Full Stack Developer Intern', 'description' => 'Build and test features for the company ERP system.', 'requirements' => 'JavaScript, PHP, SQL', 'allowance' => 1100],
        ['company' => 'Klang Systems Sdn Bhd', 'ssm' => 'TEST-0009', 'state' => 'Selangor', 'email' => 'hr9@test.com', 'title' => 'IT Support Intern', 'description' => 'Handle helpdesk tickets and set up staff laptops.', 'requirements' => 'Windows, troubleshooting, communication', 'allowance' => 800],
        ['company' => 'Subang Digital Sdn Bhd', 'ssm' => 'TEST-0010', 'state' => 'Selangor', 'email' => 'hr10@test.com', 'title' => 'Cloud & DevOps Intern', 'description' => 'Help automate deployments and monitor cloud services.', 'requirements' => 'Docker, Linux, AWS basics', 'allowance' => 1200],
    ];

    public function run(): void
    {
        foreach (self::POSITIONS as $row) {
            DB::transaction(function () use ($row): void {
                $company = Company::query()->where('company_name', $row['company'])->first() ?? $this->createCompany($row);
                $branch = CompanyBranch::query()->where('company_id', $company->company_id)->orderByDesc('is_hq')->first()
                    ?? $this->createHeadquarters($company, $row['state']);

                if (InternshipPosition::query()->where('company_id', $company->company_id)->where('position_title', $row['title'])->exists()) {
                    return;
                }

                InternshipPosition::forceCreate([
                    'company_id' => $company->company_id,
                    'branch_id' => $branch->branch_id,
                    'position_title' => $row['title'],
                    'description' => $row['description'],
                    'requirements' => $row['requirements'],
                    'vacancies' => 2,
                    'allowance' => $row['allowance'],
                    'application_deadline' => '2027-02-15',
                    'position_status' => 'open',
                    'start_date' => '2027-03-01',
                    'end_date' => '2027-08-13',
                ]);
            });
        }
    }

    /**
     * @param  array{company: string, ssm: string, state: string, email: string}  $row
     */
    private function createCompany(array $row): Company
    {
        $user = User::query()->where('email', $row['email'])->first()
            ?? User::factory()->role(UserRole::Company)->create(['email' => $row['email'], 'password_hash' => self::PASSWORD]);

        return Company::create([
            'user_id' => $user->user_id,
            'company_name' => $row['company'],
            'ssm_no' => $row['ssm'],
            'industry' => 'IT',
            'address' => $row['state'],
            'approval_status' => 'approved',
        ]);
    }

    private function createHeadquarters(Company $company, string $state): CompanyBranch
    {
        return CompanyBranch::create([
            'company_id' => $company->company_id,
            'branch_name' => 'HQ',
            'address' => $state,
            'state' => $state,
            'is_hq' => true,
            'branch_status' => 'active',
        ]);
    }
}
