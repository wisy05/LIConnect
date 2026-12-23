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
use Illuminate\Support\Facades\DB;

/**
 * One empty FTMK account per role, for testing the whole workflow from the start.
 * Every account uses the password "abcd1234".
 *
 * Safe to run on an existing database: accounts that already exist are skipped.
 * php artisan db:seed --class=FtmkDummySeeder
 */
class FtmkDummySeeder extends Seeder
{
    public const PASSWORD = 'abcd1234';

    /**
     * @var array<string, string> role value => login email
     */
    public const EMAILS = [
        'student' => 'ftmk.student@liconnect.test',
        'faculty_supervisor' => 'ftmk.lecturer@liconnect.test',
        'admin' => 'ftmk.admin@liconnect.test',
        'company' => 'ftmk.company@liconnect.test',
        'company_supervisor' => 'ftmk.supervisor@liconnect.test',
    ];

    public function run(): void
    {
        if (User::query()->whereIn('email', self::EMAILS)->exists()) {
            return;
        }

        DB::transaction(function (): void {
            Student::create([
                'user_id' => $this->account(UserRole::Student)->user_id,
                'matric_no' => 'B032599001',
                'full_name' => 'FTMK Dummy Student',
                'programme' => 'BITS',
                'phone_no' => '012-000 0001',
                'cgpa' => 3.50,
                'session' => '2026/2027',
            ]);

            FacultySupervisor::create([
                'user_id' => $this->account(UserRole::FacultySupervisor)->user_id,
                'full_name' => 'Dr. FTMK Dummy Lecturer',
                'faculty' => 'FTMK',
                'phone_no' => '06-000 0001',
                'office' => 'FTMK',
            ]);

            Administrator::create([
                'user_id' => $this->account(UserRole::Admin)->user_id,
                'full_name' => 'FTMK Dummy Admin',
                'faculty' => 'FTMK',
            ]);

            $company = Company::create([
                'user_id' => $this->account(UserRole::Company)->user_id,
                'company_name' => 'FTMK Dummy Company Sdn Bhd',
                'ssm_no' => '202699000001',
                'industry' => 'Software & Cloud Services',
                'address' => 'Jalan Ujian 1, 50450 Kuala Lumpur',
                'contact_email' => self::EMAILS['company'],
                'contact_no' => '03-0000 0001',
                'description' => 'Dummy company for testing.',
                'approval_status' => 'approved',
                'hr_contact_name' => 'FTMK Dummy HR',
            ]);

            CompanyBranch::create([
                'company_id' => $company->company_id,
                'branch_name' => 'Kuala Lumpur (HQ)',
                'address' => 'Jalan Ujian 1',
                'state' => 'Kuala Lumpur',
                'is_hq' => true,
                'branch_status' => 'active',
            ]);

            CompanySupervisor::create([
                'user_id' => $this->account(UserRole::CompanySupervisor)->user_id,
                'company_id' => $company->company_id,
                'full_name' => 'FTMK Dummy Supervisor',
                'job_title' => 'Software Engineer',
                'phone_no' => '012-000 0002',
            ]);
        });
    }

    private function account(UserRole $role): User
    {
        return User::factory()->role($role)->create([
            'email' => self::EMAILS[$role->value],
            'password_hash' => self::PASSWORD,
        ]);
    }
}
