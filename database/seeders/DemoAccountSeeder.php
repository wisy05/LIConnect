<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Administrator;
use App\Models\Company;
use App\Models\CompanyBranch;
use App\Models\CompanySupervisor;
use App\Models\FacultySupervisor;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One login per portal, matching the personas in the Figma design.
 * Every account uses the password "password", except students (STUDENT_PASSWORD)
 * and the logins listed in PASSWORD_OVERRIDES.
 */
class DemoAccountSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /**
     * Password of every seeded student account, chosen by the project owner.
     */
    public const STUDENT_PASSWORD = 'abcd1234';

    /**
     * @var array<string, string> role value => login email
     */
    public const EMAILS = [
        'student' => 'b032520043@student.utem.edu.my',
        'company' => 'hr@nexora.example.my',
        'company_supervisor' => 'farah.lim@nexora.example.my',
        'faculty_supervisor' => 'safiza@utem.example.my',
        'admin' => 'ameer@utem.example.my',
    ];

    /**
     * Demo logins whose password was chosen by the project owner (others use PASSWORD).
     *
     * @var array<string, string> email => password
     */
    public const PASSWORD_OVERRIDES = [
        'safiza@utem.example.my' => 'abcd1234',
        'b032520043@student.utem.edu.my' => 'abcd1234',
    ];

    public const EXTRA_ADMIN_EMAIL = 'admin@utem.example.my';

    public const EXTRA_ADMIN_PASSWORD = 'abcd1234';

    public const EXTRA_COMPANY_EMAIL = 'hr@petrodigital.example.my';

    public const EXTRA_COMPANY_PASSWORD = 'abcd1234';

    public const EXTRA_SUPERVISOR_EMAIL = 'sv@petrodigital.example.my';

    public const EXTRA_SUPERVISOR_PASSWORD = 'abcd1234';

    public function run(): void
    {
        FacultySupervisor::create([
            'user_id' => $this->account(UserRole::FacultySupervisor)->user_id,
            'full_name' => 'Dr. Safiza Kamal',
            'faculty' => 'FTMK',
            'phone_no' => '06-270 2411',
            'office' => 'Block B, Level 2, Room 2-14',
        ]);

        Administrator::create([
            'user_id' => $this->account(UserRole::Admin)->user_id,
            'full_name' => 'Ameer Ashraf',
            'faculty' => 'FTMK',
        ]);

        // Second admin login requested by the project owner (own password).
        Administrator::create([
            'user_id' => User::factory()->role(UserRole::Admin)->create([
                'email' => self::EXTRA_ADMIN_EMAIL,
                'password_hash' => self::EXTRA_ADMIN_PASSWORD,
            ])->user_id,
            'full_name' => 'LIConnect Administrator',
            'faculty' => 'FTMK',
        ]);

        Student::create([
            'user_id' => $this->account(UserRole::Student)->user_id,
            'matric_no' => 'B032520043',
            'full_name' => 'Muhammad Haziq Darwisy',
            'programme' => 'BITS',
            'phone_no' => '012-778 2210',
            'cgpa' => 3.71,
            'session' => '2026/2027',
        ]);

        $company = Company::create([
            'user_id' => $this->account(UserRole::Company)->user_id,
            'company_name' => 'Nexora Tech Sdn Bhd',
            'ssm_no' => '201901023456',
            'industry' => 'Software & Cloud Services',
            'address' => 'Menara Nexora, Jalan Ampang, 50450 Kuala Lumpur',
            'contact_email' => self::EMAILS['company'],
            'contact_no' => '03-2181 5500',
            'website' => 'https://nexora.example.my',
            'description' => 'Nexora Tech builds HR and payroll software for Malaysian SMEs.',
            'approval_status' => 'approved',
            'hr_contact_name' => 'Pn. Aisyah Rahman',
        ]);

        CompanyBranch::create([
            'company_id' => $company->company_id,
            'branch_name' => 'Kuala Lumpur (HQ)',
            'address' => 'Menara Nexora, Jalan Ampang',
            'state' => 'Kuala Lumpur',
            'is_hq' => true,
            'branch_status' => 'active',
        ]);

        CompanySupervisor::create([
            'user_id' => $this->account(UserRole::CompanySupervisor)->user_id,
            'company_id' => $company->company_id,
            'full_name' => 'Farah Lim Wei Ying',
            'job_title' => 'Senior Software Engineer',
            'phone_no' => '012-345 6789',
        ]);
    }

    /**
     * The seeded password of a demo login.
     */
    public static function passwordFor(string $email): string
    {
        return self::PASSWORD_OVERRIDES[$email] ?? self::PASSWORD;
    }

    private function account(UserRole $role): User
    {
        return User::factory()->role($role)->create([
            'email' => self::EMAILS[$role->value],
            'password_hash' => self::passwordFor(self::EMAILS[$role->value]),
        ]);
    }
}
