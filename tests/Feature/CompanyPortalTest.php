<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Enums\PositionStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Auth\CompanyActivationController;
use App\Models\Application;
use App\Models\Company;
use App\Models\InternshipPosition;
use App\Models\PlacementChangeRequest;
use App\Models\Student;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DemoAccountSeeder;
use Database\Seeders\LecturerCaseloadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Company portal against the seeded demo data (Nexora Tech HR).
 */
class CompanyPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->company = $this->signInAs(UserRole::Company)->company;
    }

    public function test_a_new_students_application_reaches_the_petrodigital_hr_list(): void
    {
        $petrodigital = Company::query()->where('company_name', 'Petrodigital Solutions')->firstOrFail();
        $position = $petrodigital->positions()->where('position_title', 'Software Intern')->firstOrFail();
        $position->update(['application_deadline' => today()->addMonth()]);

        $studentUser = User::factory()->role(UserRole::Student)->create();
        $student = Student::factory()->create(['user_id' => $studentUser->user_id, 'full_name' => 'Amar Test']);
        $resume = $student->documents()->create(['document_type' => 'resume', 'file_name' => 'cv.pdf', 'file_path' => 'cv.pdf']);
        $letter = $student->documents()->create(['document_type' => 'letter', 'file_name' => 'letter.pdf', 'file_path' => 'letter.pdf']);

        $this->actingAs($studentUser)->post(route('student.applications.store', $petrodigital), [
            'position_id' => $position->position_id,
            'resume_id' => $resume->document_id,
            'letter_id' => $letter->document_id,
        ])->assertRedirect(route('student.applications.index'));

        $hr = User::query()->where('email', DemoAccountSeeder::EXTRA_COMPANY_EMAIL)->firstOrFail();

        $this->actingAs($hr)->get(route('company.applications.index'))
            ->assertOk()
            ->assertSee('Amar Test')
            ->assertSee('Software Intern');

        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $hr->user_id, 'notif_type' => 'application']);
    }

    public function test_interview_notification_tells_the_student_when_and_where(): void
    {
        $application = $this->application('Nur Aisyah Binti Kamal');
        $interviewAt = now()->addWeek()->setTime(14, 30);

        $this->post(route('company.applications.decide', $application), [
            'decision' => 'interview',
            'interview_at' => $interviewAt->format('Y-m-d\TH:i'),
            'interview_location' => 'https://meet.example.com/nexora-intern',
            'feedback' => 'Please prepare a short demo of a past project.',
        ])->assertSessionHasNoErrors();

        $notification = UserNotification::query()
            ->where('user_id', $application->student->user_id)
            ->where('notif_type', 'application')
            ->latest('notification_id')
            ->firstOrFail();

        $this->assertSame($interviewAt->format('l, d F Y'), $notification->details['Interview date']);
        $this->assertSame('2:30 PM', $notification->details['Interview time']);
        $this->assertSame('https://meet.example.com/nexora-intern', $notification->details['Venue / meeting link']);
        $this->assertStringContainsString('#application-'.$application->application_id, $notification->action_url);

        $this->actingAs($application->student->user)
            ->get(route('notifications.show', $notification))
            ->assertOk()
            ->assertSee('Interview scheduled')
            ->assertSee($interviewAt->format('l, d F Y'))
            ->assertSee('2:30 PM')
            ->assertSee('https://meet.example.com/nexora-intern')
            ->assertSee('Please prepare a short demo of a past project.');

        $this->assertTrue($notification->fresh()->is_read);
        $this->assertSame('https://meet.example.com/nexora-intern', $application->fresh()->interview_location);
    }

    public function test_users_cannot_open_other_peoples_notifications(): void
    {
        $other = UserNotification::send(User::factory()->create()->user_id, 'Private', 'x');

        $this->get(route('notifications.show', $other))->assertNotFound();
        $this->assertFalse($other->fresh()->is_read);
    }

    private function application(string $studentName): Application
    {
        return Application::query()
            ->whereHas('student', fn ($query) => $query->where('full_name', $studentName))
            ->whereHas('position', fn ($query) => $query->where('company_id', $this->company->company_id))
            ->firstOrFail();
    }

    public function test_dashboard_shows_the_companys_own_numbers(): void
    {
        $this->get(route('company.dashboard'))
            ->assertOk()
            ->assertSee('Nexora Tech')
            ->assertSee('Confirm transfer – Nur Zulaikha');
    }

    public function test_profile_update_is_saved_with_logo(): void
    {
        $this->from(route('company.profile.edit'))->put(route('company.profile.update'), [
            'name' => 'Nexora Technologies Sdn Bhd',
            'ssm_no' => '201901023456',
            'industry' => 'Software & Cloud Services',
            'address' => 'Menara Nexora, Jalan Ampang',
            'email' => 'talent@nexora.example.my',
            'phone' => '03-2170 8800',
            'about' => 'Cloud HR software.',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect(route('company.profile.edit'));

        $company = $this->company->fresh();
        $this->assertSame('Nexora Technologies Sdn Bhd', $company->company_name);
        $this->assertSame('talent@nexora.example.my', $company->contact_email);
        Storage::disk('local')->assertExists($company->logo_path);
    }

    public function test_ssm_number_must_be_unique_across_companies(): void
    {
        $other = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();

        $this->put(route('company.profile.update'), [
            'name' => 'Nexora Tech Sdn Bhd',
            'ssm_no' => $other->ssm_no,
            'industry' => 'Software & Cloud Services',
            'address' => 'KL',
            'email' => 'hr@nexora.example.my',
            'phone' => '03',
        ])->assertSessionHasErrors('ssm_no');
    }

    public function test_position_can_be_saved_as_an_incomplete_draft(): void
    {
        $this->post(route('company.positions.store'), [
            'title' => 'Cloud Intern',
            'action' => 'draft',
        ])->assertRedirect(route('company.positions.index'));

        $this->assertDatabaseHas('INTERNSHIP_POSITION', [
            'company_id' => $this->company->company_id,
            'position_title' => 'Cloud Intern',
            'position_status' => PositionStatus::Draft->value,
        ]);
    }

    public function test_publishing_a_position_requires_all_details(): void
    {
        $this->post(route('company.positions.store'), ['title' => 'Cloud Intern', 'action' => 'publish'])
            ->assertSessionHasErrors(['branch', 'vacancies', 'description', 'deadline']);
    }

    public function test_company_can_publish_a_complete_position(): void
    {
        $this->post(route('company.positions.store'), [
            'title' => 'Cloud Intern',
            'branch' => $this->company->headquarters->branch_id,
            'vacancies' => 2,
            'description' => 'Help the platform team automate deployments.',
            'requirements' => 'Linux, Docker',
            'allowance' => 900,
            'deadline' => '2026-12-31',
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'action' => 'publish',
        ])->assertRedirect(route('company.positions.index'));

        $position = InternshipPosition::query()->where('position_title', 'Cloud Intern')->firstOrFail();
        $this->assertSame(PositionStatus::Open, $position->position_status);
    }

    public function test_position_form_has_no_eligible_programmes_field(): void
    {
        $this->get(route('company.positions.create'))
            ->assertOk()
            ->assertDontSee('Eligible programmes');
    }

    public function test_company_cannot_use_another_companys_branch_or_edit_its_positions(): void
    {
        $other = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();

        $this->post(route('company.positions.store'), [
            'title' => 'X', 'branch' => $other->branches()->value('branch_id'), 'action' => 'draft',
        ])->assertSessionHasErrors('branch');

        $this->get(route('company.positions.edit', $other->positions()->firstOrFail()))->assertNotFound();
    }

    public function test_position_update_is_saved(): void
    {
        $position = $this->company->positions()->where('position_title', 'DevOps Intern')->firstOrFail();

        $this->put(route('company.positions.update', $position), [
            'title' => 'DevOps Engineer Intern',
            'branch' => $this->company->headquarters->branch_id,
            'vacancies' => 3,
            'description' => 'CI/CD pipelines.',
            'requirements' => 'Docker, AWS',
            'deadline' => '2026-12-20',
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'action' => 'publish',
        ])->assertRedirect(route('company.positions.index'));

        $position->refresh();
        $this->assertSame('DevOps Engineer Intern', $position->position_title);
        $this->assertSame(PositionStatus::Open, $position->position_status);
    }

    public function test_scheduling_an_interview_saves_the_date_and_notifies_the_student(): void
    {
        $application = $this->application('Nur Aisyah Binti Kamal');

        $this->post(route('company.applications.decide', $application), [
            'decision' => 'interview',
            'interview_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'feedback' => 'Online interview via Teams.',
        ])->assertRedirect(route('company.applications.show', $application));

        $application->refresh();
        $this->assertSame(ApplicationStatus::Interview, $application->application_status);
        $this->assertNotNull($application->interview_date);
        $this->assertSame('Online interview via Teams.', $application->company_feedback);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $application->student->user_id, 'notif_type' => 'application']);
    }

    public function test_scheduling_an_interview_requires_a_date(): void
    {
        $this->post(route('company.applications.decide', $this->application('Nur Aisyah Binti Kamal')), ['decision' => 'interview'])
            ->assertSessionHasErrors('interview_at');
    }

    public function test_company_cannot_decide_on_another_companys_application(): void
    {
        $foreign = Application::query()->whereHas('position', fn ($query) => $query->where('company_id', '!=', $this->company->company_id))->firstOrFail();

        $this->post(route('company.applications.decide', $foreign), ['decision' => 'reject'])->assertNotFound();
        $this->get(route('company.applications.show', $foreign))->assertNotFound();
    }

    public function test_decision_is_locked_once_the_student_is_placed(): void
    {
        $haziq = Application::query()->whereHas('student', fn ($query) => $query->where('matric_no', 'B032520043'))
            ->whereHas('placement')->firstOrFail();

        $this->post(route('company.applications.decide', $haziq), ['decision' => 'reject'])->assertSessionHasErrors('decision');
    }

    public function test_confirming_an_accepted_student_creates_a_pending_placement(): void
    {
        $application = $this->application('Siti Hajar Rosli');
        $supervisor = $this->company->supervisors()->firstOrFail();

        $this->post(route('company.placements.confirm', $application), [
            'branch' => $this->company->headquarters->branch_id,
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'supervisor' => $supervisor->company_sv_id,
        ])->assertRedirect(route('company.placements.index'));

        $this->assertDatabaseHas('PLACEMENT', [
            'application_id' => $application->application_id,
            'company_sv_id' => $supervisor->company_sv_id,
            'placement_status' => PlacementStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => User::query()->where('role', UserRole::Admin)->value('user_id'), 'notif_type' => 'placement']);

        $this->post(route('company.placements.confirm', $application), [
            'branch' => $this->company->headquarters->branch_id, 'start_date' => '2027-02-01', 'end_date' => '2027-07-31', 'supervisor' => $supervisor->company_sv_id,
        ])->assertSessionHasErrors('branch');
    }

    public function test_confirming_a_placement_requires_a_supervisor_of_this_company(): void
    {
        $foreignSupervisor = User::factory()->role(UserRole::CompanySupervisor)->create();
        $other = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();
        $foreignSupervisorId = $other->supervisors()->create(['user_id' => $foreignSupervisor->user_id, 'full_name' => 'X'])->company_sv_id;

        $this->post(route('company.placements.confirm', $this->application('Lim Jia Hui')), [
            'branch' => $this->company->headquarters->branch_id,
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'supervisor' => $foreignSupervisorId,
        ])->assertSessionHasErrors('supervisor');
    }

    public function test_confirming_a_transfer_moves_the_placement(): void
    {
        $changeRequest = PlacementChangeRequest::query()
            ->whereHas('placement.student', fn ($query) => $query->where('full_name', 'Nur Zulaikha'))
            ->firstOrFail();
        $supervisor = $this->company->supervisors()->where('full_name', 'Encik Rahman Ali')->firstOrFail();

        $this->post(route('company.transfers.decide', $changeRequest), [
            'decision' => 'confirm',
            'supervisor' => $supervisor->company_sv_id,
            'report_date' => '2026-12-02',
        ])->assertRedirect(route('company.transfers.index'));

        $placement = $changeRequest->placement->fresh();
        $this->assertSame($this->company->company_id, $placement->company_id);
        $this->assertSame($changeRequest->new_branch_id, $placement->branch_id);
        $this->assertSame($supervisor->company_sv_id, $placement->company_sv_id);
        $this->assertSame(RequestStatus::Approved, $changeRequest->fresh()->request_status);
        $this->assertDatabaseHas('CHANGE_APPROVAL', ['request_id' => $changeRequest->request_id, 'approver_role' => 'company', 'decision' => 'approved']);
    }

    public function test_confirming_a_transfer_requires_a_supervisor(): void
    {
        $changeRequest = PlacementChangeRequest::query()->whereHas('placement.student', fn ($query) => $query->where('full_name', 'Nur Zulaikha'))->firstOrFail();

        $this->post(route('company.transfers.decide', $changeRequest), ['decision' => 'confirm'])
            ->assertSessionHasErrors(['supervisor', 'report_date']);
    }

    public function test_company_cannot_decide_a_transfer_not_addressed_to_it(): void
    {
        $haziqRequest = PlacementChangeRequest::query()->whereHas('placement.student', fn ($query) => $query->where('matric_no', 'B032520043'))
            ->where('request_status', RequestStatus::Pending)->firstOrFail();

        $this->post(route('company.transfers.decide', $haziqRequest), ['decision' => 'reject'])->assertNotFound();
    }

    public function test_invited_company_can_activate_its_account_with_the_signed_link(): void
    {
        auth()->logout();
        $invited = User::query()->where('email', 'hr@sinarrobotics.example.my')->firstOrFail();
        $url = CompanyActivationController::invitationUrl($invited);

        $page = $this->get($url)->assertOk()->assertSee('Sinar Robotics Sdn Bhd');
        preg_match('/<form method="POST" action="([^"]+)"/', $page->getContent(), $form);

        $this->post(html_entity_decode($form[1]), [
            'email' => 'hr@sinarrobotics.example.my',
            'password' => 'Sinar12345',
            'password_confirmation' => 'Sinar12345',
        ])->assertRedirect(route('login'));

        $invited->refresh();
        $this->assertSame(AccountStatus::Active, $invited->account_status);
        $this->assertTrue(Hash::check('Sinar12345', $invited->password_hash));
    }

    public function test_activation_link_must_be_signed_and_unused(): void
    {
        auth()->logout();
        $invited = User::query()->where('email', 'hr@sinarrobotics.example.my')->firstOrFail();

        $this->get(route('company.activation', $invited))->assertForbidden();

        $invited->update(['account_status' => AccountStatus::Active]);
        $this->get(CompanyActivationController::invitationUrl($invited))->assertNotFound();
    }

    public function test_activation_email_must_match_the_invitation(): void
    {
        auth()->logout();
        $invited = User::query()->where('email', 'hr@sinarrobotics.example.my')->firstOrFail();
        $page = $this->get(CompanyActivationController::invitationUrl($invited));
        preg_match('/<form method="POST" action="([^"]+)"/', $page->getContent(), $form);

        $this->post(html_entity_decode($form[1]), [
            'email' => 'attacker@example.com',
            'password' => 'Sinar12345',
            'password_confirmation' => 'Sinar12345',
        ])->assertSessionHasErrors('email');
    }

    public function test_invited_account_cannot_log_in_before_activation(): void
    {
        auth()->logout();

        $this->post(route('login.store'), ['email' => 'hr@sinarrobotics.example.my', 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_applications_can_be_searched_by_matric_number(): void
    {
        $this->get(route('company.applications.index', ['q' => 'B032410111']))
            ->assertOk()
            ->assertSee('Nur Aisyah')
            ->assertDontSee('Lee Wei Jie');
    }

    public function test_applications_list_only_shows_this_companys_applicants(): void
    {
        $this->assertTrue(Student::query()->where('full_name', 'Nur Zulaikha')->exists());

        $this->get(route('company.applications.index'))->assertOk()->assertDontSee('Nur Zulaikha');
    }

    public function test_borneo_digital_hr_can_sign_in_to_the_company_portal(): void
    {
        $this->post(route('logout'));

        $this->post(route('login'), ['email' => LecturerCaseloadSeeder::BORNEO_HR_EMAIL, 'password' => LecturerCaseloadSeeder::BORNEO_HR_PASSWORD])
            ->assertRedirect(route('company.dashboard'));

        $this->assertSame('Borneo Digital Sdn Bhd', auth()->user()->company->company_name);
        $this->assertTrue(auth()->user()->company->positions()->where('position_title', 'Web Developer Intern')->where('position_status', PositionStatus::Open)->exists());
    }
}
