<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * Portal route prefix => role allowed to open it.
     *
     * @var array<string, UserRole>
     */
    private const PORTAL_ROLES = [
        'student' => UserRole::Student,
        'company' => UserRole::Company,
        'supervisor' => UserRole::CompanySupervisor,
        'lecturer' => UserRole::FacultySupervisor,
        'admin' => UserRole::Admin,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['home', []],
            'login' => ['login', []],
            'register' => ['register', []],
            'forgot password' => ['password.request', []],
            'student dashboard' => ['student.dashboard', []],
            'student profile' => ['student.profile.edit', []],
            'student companies' => ['student.companies.index', []],
            'student company detail' => ['student.companies.show', ['company' => '1']],
            'student company request' => ['student.companies.request.create', []],
            'student applications' => ['student.applications.index', []],
            'student documents' => ['student.documents.index', []],
            'student letter' => ['student.documents.letter.create', []],
            'student logbook' => ['student.logbook.index', []],
            'student reports' => ['student.reports.index', []],
            'student placement changes' => ['student.placement-changes.index', []],
            'student new placement change' => ['student.placement-changes.create', []],
            'company dashboard' => ['company.dashboard', []],
            'company profile' => ['company.profile.edit', []],
            'company positions' => ['company.positions.index', []],
            'company new position' => ['company.positions.create', []],
            'company edit position' => ['company.positions.edit', ['position' => '1']],
            'company applications' => ['company.applications.index', []],
            'company application review' => ['company.applications.show', ['application' => '1']],
            'company placements' => ['company.placements.index', []],
            'company transfers' => ['company.transfers.index', []],
            'supervisor dashboard' => ['supervisor.dashboard', []],
            'supervisor profile' => ['supervisor.profile.edit', []],
            'supervisor interns' => ['supervisor.interns.index', []],
            'supervisor intern detail' => ['supervisor.interns.show', ['intern' => '1']],
            'supervisor logbook' => ['supervisor.logbook.index', []],
            'supervisor logbook selected entry' => ['supervisor.logbook.index', ['entry' => '1', 'status' => 'all']],
            'supervisor notifications' => ['supervisor.notifications.index', []],
            'supervisor evaluations' => ['supervisor.evaluations.index', []],
            'supervisor evaluation form' => ['supervisor.evaluations.create', ['intern' => '4']],
            'supervisor evaluation record' => ['supervisor.evaluations.show', ['intern' => '6']],
            'lecturer dashboard' => ['lecturer.dashboard', []],
            'lecturer profile' => ['lecturer.profile.edit', []],
            'lecturer students' => ['lecturer.students.index', []],
            'lecturer student detail' => ['lecturer.students.show', ['student' => '1']],
            'lecturer reports' => ['lecturer.reports.index', []],
            'lecturer reviewed report' => ['lecturer.reports.index', ['report' => '1']],
            'lecturer change requests' => ['lecturer.change-requests.index', []],
            'lecturer decided change request' => ['lecturer.change-requests.index', ['request' => '1']],
            'lecturer visits' => ['lecturer.visits.index', []],
            'lecturer claims' => ['lecturer.claims.index', []],
            'lecturer new claim' => ['lecturer.claims.create', []],
            'admin dashboard' => ['admin.dashboard', []],
            'admin users' => ['admin.users.index', []],
            'admin add user' => ['admin.users.create', []],
            'admin edit user' => ['admin.users.edit', ['user' => '2']],
            'admin company requests' => ['admin.companies.index', []],
            'admin registered companies' => ['admin.companies.index', ['tab' => 'registered']],
            'admin rejected companies' => ['admin.companies.index', ['tab' => 'rejected']],
            'admin add company' => ['admin.companies.create', []],
            'admin add company direct' => ['admin.companies.create', ['source' => 'direct']],
            'admin company request review' => ['admin.company-requests.show', ['companyRequest' => '1']],
            'admin assignments' => ['admin.assignments.index', []],
            'admin assignments suggested' => ['admin.assignments.index', ['suggest' => '1']],
            'admin placements' => ['admin.placements.index', []],
            'admin placement changes' => ['admin.placement-changes.index', []],
            'admin completed placement changes' => ['admin.placement-changes.index', ['stage' => 'completed']],
            'admin paid claims' => ['admin.claims.index', ['status' => 'paid']],
            'admin filtered reports' => ['admin.reports.index', ['programme' => 'BITS', 'state' => 'Kuala Lumpur']],
            'admin claims' => ['admin.claims.index', []],
            'admin claim payments' => ['admin.claims.payments.index', []],
            'admin reports' => ['admin.reports.index', []],
        ];
    }

    /**
     * @param  array<string, string>  $parameters
     */
    #[DataProvider('pages')]
    public function test_page_renders(string $route, array $parameters): void
    {
        $portal = strstr($route, '.', true);

        // Guest pages (home, login, register…) are opened signed out.
        if (isset(self::PORTAL_ROLES[$portal])) {
            $this->signInAs(self::PORTAL_ROLES[$portal]);
        }

        $this->get(route($route, $parameters))->assertOk();
    }

    public function test_portals_require_login(): void
    {
        foreach (array_keys(self::PORTAL_ROLES) as $portal) {
            $this->get(route($portal.'.dashboard'))->assertRedirect(route('login'));
        }
    }

    public function test_users_are_sent_to_their_own_portal(): void
    {
        $this->signInAs(UserRole::Student);

        $this->get(route('admin.dashboard'))->assertRedirect(route('student.dashboard'));
        $this->get(route('login'))->assertRedirect(route('student.dashboard'));
    }

    public function test_suspended_accounts_are_logged_out(): void
    {
        $user = $this->signInAs(UserRole::Student);
        $user->update(['account_status' => 'suspended']);

        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
