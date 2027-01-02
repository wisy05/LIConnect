<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Administrator;
use App\Models\Application;
use App\Models\Company;
use App\Models\Student;
use App\Models\User;
use App\Support\CompanyDatabase;
use App\Support\Lookups;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The Company module in a separate database, shaped like the teammate's MariaDB.
 */
class CompanyModuleDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'database.connections.company_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'database.modules.company' => 'company_test',
        ]);
        $this->createTeammateTables();

        $this->hr = User::factory()->role(UserRole::Company)->create();
        $this->company = Company::create(['user_id' => $this->hr->user_id, 'company_name' => 'Kita Tech Sdn Bhd', 'ssm_no' => 'SSM-1', 'approval_status' => 'Approved']);
        $branch = $this->company->branches()->create(['branch_name' => 'Melaka', 'state' => 'Melaka', 'is_hq' => true, 'branch_status' => 'Active']);
        DB::connection('company_test')->table('internship_position')->insert([
            'position_id' => 5000, 'company_id' => $this->company->company_id, 'branch_id' => $branch->branch_id, 'position_title' => 'Cloud Intern', 'position_status' => 'Open',
        ]);
    }

    public function test_companies_are_stored_only_in_the_module_database_with_a_placeholder_owner(): void
    {
        $this->assertDatabaseMissing('COMPANY', ['company_name' => 'Kita Tech Sdn Bhd']);
        $this->assertDatabaseHas('company', ['company_id' => $this->company->company_id, 'user_id' => -$this->hr->user_id], 'company_test');

        $account = DB::connection('company_test')->table('user_account')->where('user_id', -$this->hr->user_id)->first();
        $this->assertSame('Inactive', $account->account_status);
        $this->assertStringNotContainsString($this->hr->email, $account->email);
        $this->assertSame($this->hr->user_id, $this->company->fresh()->user_id);
    }

    public function test_an_hr_account_resolves_its_company_lazily_and_eagerly(): void
    {
        $this->assertTrue($this->hr->company->is($this->company));
        $this->assertTrue(User::query()->with('company')->findOrFail($this->hr->user_id)->company->is($this->company));
        $this->assertTrue(Company::query()->with('user')->findOrFail($this->company->company_id)->user->is($this->hr));
    }

    public function test_a_teammates_company_is_not_linked_to_the_local_account_with_the_same_id(): void
    {
        DB::connection('company_test')->table('user_account')->insert(['user_id' => $this->hr->user_id, 'email' => 'hr@theirs.example', 'password_hash' => 'x', 'role' => 'Company', 'account_status' => 'Active']);
        DB::connection('company_test')->table('company')->insert(['company_id' => 101, 'user_id' => $this->hr->user_id, 'company_name' => 'Theirs', 'ssm_no' => 'SSM-2', 'approval_status' => 'Approved']);

        $theirs = Company::query()->findOrFail(101);

        $this->assertNull($theirs->user_id);
        $this->assertNull($theirs->user);
        $this->assertTrue($this->hr->fresh()->company->is($this->company));
    }

    public function test_a_company_without_an_hr_account_can_be_saved(): void
    {
        $company = Company::create(['company_name' => 'No HR', 'ssm_no' => 'SSM-3', 'approval_status' => 'approved']);

        $this->assertNull($company->fresh()->user_id);
        $this->assertDatabaseHas('company', ['company_name' => 'No HR', 'user_id' => CompanyDatabase::UNASSIGNED_ACCOUNT], 'company_test');
    }

    public function test_company_portal_pages_combine_both_databases(): void
    {
        $student = Student::factory()->create(['full_name' => 'Amar Test']);
        Application::factory()->create([
            'student_id' => $student->student_id,
            'position_id' => $this->company->positions()->value('position_id'),
            'application_status' => ApplicationStatus::Accepted,
        ]);

        $this->actingAs($this->hr);
        $this->get(route('company.dashboard'))->assertOk()->assertSee('Amar Test');
        $this->get(route('company.applications.index'))->assertOk()->assertSee('Amar Test')->assertSee('Cloud Intern');
        $this->get(route('company.placements.index'))->assertOk()->assertSee('Amar Test');
        $this->get(route('company.positions.index'))->assertOk()
            ->assertViewHas('positions', fn (array $positions): bool => $positions[0]['applicants'] === 1 && $positions[0]['status'] === 'Open');
    }

    public function test_students_can_search_and_open_companies(): void
    {
        $this->actingAs(Student::factory()->create()->user);

        $this->get(route('student.companies.index', ['q' => 'Cloud', 'state' => 'Melaka']))->assertOk()->assertSee('Kita Tech');
        $this->get(route('student.companies.show', $this->company))->assertOk()->assertSee('Cloud Intern');
    }

    public function test_admin_registers_and_searches_companies_in_the_module_database(): void
    {
        $this->actingAs(Administrator::factory()->create(['faculty' => null])->user);

        $details = [
            'source' => 'direct', 'name' => 'Baru Sdn Bhd', 'ssm_no' => 'SSM-9', 'industry' => array_key_first(Lookups::industries()),
            'address' => 'Ayer Keroh, Melaka', 'email' => 'info@baru.example', 'phone' => '0123456789',
            'hr_name' => 'Puan HR', 'hr_email' => 'hr@baru.example', 'approval_status' => 'approved',
        ];

        $this->post(route('admin.companies.store'), ['approval_status' => 'hidden'] + $details)->assertSessionHasErrors('approval_status');
        $this->post(route('admin.companies.store'), $details)->assertSessionHasNoErrors();

        $hr = User::query()->where('email', 'hr@baru.example')->firstOrFail();
        $this->assertSame('Baru Sdn Bhd', $hr->company->company_name);
        $this->assertDatabaseHas('company_branch', ['company_id' => $hr->company->company_id, 'is_hq' => true], 'company_test');
        $this->get(route('admin.users.index', ['q' => 'Baru Sdn']))->assertOk()->assertSee('hr@baru.example');
        $this->get(route('admin.companies.index', ['tab' => 'registered']))->assertOk()->assertSee('Baru Sdn Bhd');
        $this->get(route('admin.reports.index', ['state' => 'Melaka']))->assertOk();
    }

    public function test_a_failure_rolls_back_both_databases(): void
    {
        try {
            CompanyDatabase::transaction(function (): void {
                $user = User::factory()->role(UserRole::Company)->create(['email' => 'gone@example.test']);
                Company::create(['user_id' => $user->user_id, 'company_name' => 'Gone', 'ssm_no' => 'SSM-4']);

                throw new \RuntimeException('stop');
            });
        } catch (\RuntimeException) {
        }

        $this->assertDatabaseMissing('USER_ACCOUNT', ['email' => 'gone@example.test']);
        $this->assertDatabaseMissing('company', ['company_name' => 'Gone'], 'company_test');
    }

    private function createTeammateTables(): void
    {
        $schema = Schema::connection('company_test');

        $schema->create('user_account', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('email', 150)->unique();
            $table->string('password_hash');
            $table->string('role', 30);
            $table->string('account_status', 20)->default('Active');
        });
        $schema->create('company', function (Blueprint $table): void {
            $table->increments('company_id');
            $table->integer('user_id');
            $table->string('company_name', 150);
            $table->string('ssm_no', 30)->unique();
            foreach (['industry', 'address', 'contact_email', 'contact_no', 'website', 'description', 'logo_path', 'certificate_path', 'hr_contact_name'] as $column) {
                $table->string($column)->nullable();
            }
            $table->string('approval_status')->default('Pending')->collation('nocase');
            $table->foreign('user_id')->references('user_id')->on('user_account');
        });
        $schema->create('company_branch', function (Blueprint $table): void {
            $table->increments('branch_id');
            $table->integer('company_id');
            $table->string('branch_name', 100);
            $table->string('address')->nullable();
            $table->string('state', 50)->nullable();
            $table->boolean('is_hq')->default(false);
            $table->string('branch_status')->default('Active')->collation('nocase');
            $table->foreign('company_id')->references('company_id')->on('company');
        });
        $schema->create('internship_position', function (Blueprint $table): void {
            $table->increments('position_id');
            $table->integer('company_id');
            $table->integer('branch_id');
            $table->string('position_title', 150);
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->integer('vacancies')->default(1);
            $table->decimal('allowance', 10, 2)->nullable();
            $table->date('application_deadline')->nullable();
            $table->string('position_status')->default('Open')->collation('nocase');
            $table->string('programmes')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreign('company_id')->references('company_id')->on('company');
            $table->foreign('branch_id')->references('branch_id')->on('company_branch');
        });
    }
}
