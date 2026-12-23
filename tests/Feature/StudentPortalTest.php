<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\LogbookStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\InternshipPosition;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Student portal against the seeded demo data (Haziq, placed at Nexora Tech).
 */
class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->student = $this->signInAs(UserRole::Student)->student;
    }

    private function placement(): Placement
    {
        return $this->student->currentPlacement()->firstOrFail();
    }

    public function test_dashboard_shows_the_students_own_data(): void
    {
        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, Haziq')
            ->assertSee('Nexora Tech Sdn Bhd (Kuala Lumpur (HQ))')
            ->assertSee('42 / 120');
    }

    public function test_profile_update_is_saved(): void
    {
        $this->from(route('student.profile.edit'))->put(route('student.profile.update'), [
            'name' => 'Muhammad Haziq Darwisy Bin Mohd Faizol',
            'phone' => '019-111 2222',
            'programme' => 'BAXI',
            'cgpa' => '3.80',
            'session' => '2026/2027-2',
        ])->assertRedirect(route('student.profile.edit'));

        $this->assertDatabaseHas('STUDENT', [
            'student_id' => $this->student->student_id,
            'full_name' => 'Muhammad Haziq Darwisy Bin Mohd Faizol',
            'phone_no' => '019-111 2222',
            'programme' => 'BAXI',
            'faculty' => 'FAIX',
            'session' => '2026/2027-2',
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $this->put(route('student.profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_company_directory_filters_by_industry(): void
    {
        $this->get(route('student.companies.index', ['industry' => 'Banking & FinTech']))
            ->assertOk()
            ->assertSee('BankFirst Berhad')
            ->assertDontSee('Kraftwerk Automation');
    }

    public function test_student_can_apply_for_an_open_position(): void
    {
        $company = Company::query()->where('company_name', 'MySejahtera Labs')->firstOrFail();
        $position = $company->positions()->where('position_title', 'DevOps Intern')->firstOrFail();
        $position->update(['application_deadline' => today()->addMonth()]);

        $this->post(route('student.applications.store', $company), [
            'position_id' => $position->position_id,
            'resume_id' => $this->student->documents()->where('document_type', 'resume')->value('document_id'),
            'letter_id' => $this->student->documents()->where('document_type', 'letter')->value('document_id'),
            'message' => 'I would love to join your DevOps team.',
        ])->assertRedirect(route('student.applications.index'));

        $this->assertDatabaseHas('APPLICATION', [
            'student_id' => $this->student->student_id,
            'position_id' => $position->position_id,
            'application_status' => ApplicationStatus::Pending->value,
            'message_to_company' => 'I would love to join your DevOps team.',
        ]);
    }

    public function test_student_cannot_apply_twice_or_with_someone_elses_resume(): void
    {
        $company = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();
        $position = $company->positions()->where('position_title', 'Data Analyst Intern')->firstOrFail();
        $otherResume = Student::factory()->create()->documents()->create(['document_type' => 'resume', 'file_name' => 'x.pdf', 'file_path' => 'x.pdf']);

        $this->post(route('student.applications.store', $company), [
            'position_id' => $position->position_id,
            'resume_id' => $otherResume->document_id,
            'letter_id' => $this->student->documents()->where('document_type', 'letter')->value('document_id'),
        ])->assertSessionHasErrors(['position_id', 'resume_id']);
    }

    public function test_student_cannot_apply_to_a_position_of_another_company(): void
    {
        $nexora = Company::query()->where('company_name', 'Nexora Tech Sdn Bhd')->firstOrFail();
        $otherPosition = InternshipPosition::query()->where('company_id', '!=', $nexora->company_id)->firstOrFail();

        $this->post(route('student.applications.store', $nexora), [
            'position_id' => $otherPosition->position_id,
            'resume_id' => $this->student->documents()->where('document_type', 'resume')->value('document_id'),
            'letter_id' => $this->student->documents()->where('document_type', 'letter')->value('document_id'),
        ])->assertSessionHasErrors('position_id');
    }

    public function test_uploading_a_resume_stores_the_file_and_archives_the_old_one(): void
    {
        $oldResume = $this->student->documents()->where('document_type', 'resume')->firstOrFail();

        $this->post(route('student.documents.store'), [
            'type' => 'resume',
            'file' => UploadedFile::fake()->create('Resume_Haziq_v4.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $newResume = $this->student->documents()->where('file_name', 'Resume_Haziq_v4.pdf')->firstOrFail();

        $this->assertSame('resume', $newResume->document_type);
        Storage::disk('local')->assertExists($newResume->file_path);
        $this->assertSame('archived', $oldResume->fresh()->document_type);
    }

    public function test_document_upload_only_accepts_pdf(): void
    {
        $this->post(route('student.documents.store'), [
            'type' => 'resume',
            'file' => UploadedFile::fake()->create('resume.docx', 100),
        ])->assertSessionHasErrors('file');
    }

    public function test_application_letter_is_generated_and_saved(): void
    {
        $company = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();

        $this->post(route('student.documents.letter.store'), [
            'company' => $company->company_id,
            'position' => $company->positions()->value('position_id'),
            'addressee' => 'Head of Talent Acquisition',
            'start_date' => '2026-09-01',
            'end_date' => '2027-02-14',
            'language' => 'en',
        ])->assertRedirect(route('student.documents.index'));

        $letter = $this->student->documents()->where('file_name', 'Letter_BankFirst.pdf')->latest('document_id')->firstOrFail();

        Storage::disk('local')->assertExists($letter->file_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($letter->file_path));
    }

    public function test_letter_preview_follows_the_chosen_language(): void
    {
        $this->get(route('student.documents.letter.create', ['language' => 'ms']))
            ->assertOk()
            ->assertSee('Tuan/Puan,')
            ->assertSee('Pengurus Sumber Manusia')
            ->assertDontSee('Dear Sir/Madam');

        $this->get(route('student.documents.letter.create'))->assertOk()->assertSee('Dear Sir/Madam');
    }

    public function test_letter_preview_can_be_downloaded_as_pdf(): void
    {
        $company = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();
        $documents = $this->student->documents()->count();

        $response = $this->get(route('student.documents.letter.download', [
            'company' => $company->company_id,
            'position' => $company->positions()->value('position_id'),
            'addressee' => 'Pengurus Sumber Manusia',
            'start_date' => '2026-09-01',
            'end_date' => '2027-02-14',
            'language' => 'ms',
        ]));

        $response->assertOk()->assertDownload('Letter_BankFirst.pdf');
        $this->assertSame($documents, $this->student->documents()->count());
    }

    public function test_student_can_open_and_download_their_own_documents(): void
    {
        $document = $this->student->documents()->create(['document_type' => 'resume', 'file_name' => 'cv.pdf', 'file_path' => 'students/cv.pdf']);
        Storage::disk('local')->put('students/cv.pdf', '%PDF-1.4 test');

        $this->get(route('student.documents.show', $document))->assertOk()->assertHeader('content-disposition', 'inline; filename=cv.pdf');
        $this->get(route('student.documents.download', $document))->assertOk()->assertDownload('cv.pdf');
    }

    public function test_documents_of_other_students_are_not_found(): void
    {
        $other = Student::factory()->create()->documents()->create(['document_type' => 'resume', 'file_name' => 'x.pdf', 'file_path' => 'x.pdf']);

        $this->get(route('student.documents.download', $other))->assertNotFound();
    }

    public function test_student_can_delete_an_unused_document_and_its_file(): void
    {
        $document = $this->student->documents()->create(['document_type' => 'transcript', 'file_name' => 'old.pdf', 'file_path' => 'students/old.pdf']);
        Storage::disk('local')->put('students/old.pdf', '%PDF-1.4 test');

        $this->from(route('student.documents.index'))
            ->delete(route('student.documents.destroy', $document))
            ->assertRedirect(route('student.documents.index'))
            ->assertSessionHas('status', 'old.pdf deleted.');

        $this->assertDatabaseMissing('STUDENT_DOCUMENT', ['document_id' => $document->document_id]);
        Storage::disk('local')->assertMissing('students/old.pdf');
    }

    public function test_documents_attached_to_an_application_cannot_be_deleted(): void
    {
        $application = $this->student->applications()->whereNotNull('document_id')->firstOrFail();

        $this->from(route('student.documents.index'))
            ->delete(route('student.documents.destroy', $application->document_id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('STUDENT_DOCUMENT', ['document_id' => $application->document_id]);
    }

    public function test_deleting_the_current_resume_restores_the_previous_one(): void
    {
        $archived = $this->student->documents()->create(['document_type' => 'archived', 'file_name' => 'Resume_v1.pdf', 'file_path' => 'students/v1.pdf']);
        $current = $this->student->documents()->create(['document_type' => 'resume', 'file_name' => 'Resume_v9.pdf', 'file_path' => 'students/v9.pdf']);
        $this->student->documents()->where('document_type', 'resume')->whereKeyNot($current->document_id)->update(['document_type' => 'archived']);
        $archived->forceFill(['uploaded_at' => now()->addMinute()])->save();

        $this->delete(route('student.documents.destroy', $current))->assertSessionHas('status');

        $this->assertSame('resume', $archived->fresh()->document_type);
    }

    public function test_documents_of_other_students_cannot_be_deleted(): void
    {
        $other = Student::factory()->create()->documents()->create(['document_type' => 'resume', 'file_name' => 'x.pdf', 'file_path' => 'x.pdf']);

        $this->delete(route('student.documents.destroy', $other))->assertNotFound();
        $this->assertDatabaseHas('STUDENT_DOCUMENT', ['document_id' => $other->document_id]);
    }

    public function test_missing_files_show_a_message_instead_of_an_error(): void
    {
        $document = $this->student->documents()->create(['document_type' => 'resume', 'file_name' => 'gone.pdf', 'file_path' => 'students/gone.pdf']);

        $this->get(route('student.documents.download', $document))
            ->assertRedirect(route('student.documents.index'))
            ->assertSessionHas('error');
    }

    public function test_closed_or_expired_positions_cannot_be_applied_for(): void
    {
        $company = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();
        $position = $company->positions()->where('position_title', 'Cybersecurity Intern')->firstOrFail();
        $position->update(['application_deadline' => today()->subDay()]);

        $this->get(route('student.companies.show', $company))->assertOk()->assertSee('Closed');

        $this->post(route('student.applications.store', $company), [
            'position_id' => $position->position_id,
            'resume_id' => $this->student->documents()->where('document_type', 'resume')->value('document_id'),
            'letter_id' => $this->student->documents()->where('document_type', 'letter')->value('document_id'),
        ])->assertRedirect(route('student.companies.show', $company).'#apply-'.$position->position_id)
            ->assertSessionHasErrors('position_id');

        $this->assertDatabaseMissing('APPLICATION', ['student_id' => $this->student->student_id, 'position_id' => $position->position_id]);
    }

    public function test_expired_positions_are_closed_by_the_daily_job(): void
    {
        $position = InternshipPosition::query()->where('position_status', 'open')->firstOrFail();
        $position->update(['application_deadline' => today()->subDay()]);

        $this->artisan('positions:close-expired')->assertSuccessful();

        $this->assertSame('closed', $position->fresh()->position_status->value);
    }

    public function test_duplicate_application_shows_a_message_on_the_company_page(): void
    {
        $application = $this->student->applications()->with('position.company')->firstOrFail();
        $company = $application->position->company;

        $this->from(route('student.companies.show', $company))->followingRedirects()->post(route('student.applications.store', $company), [
            'position_id' => $application->position_id,
            'resume_id' => $this->student->documents()->where('document_type', 'resume')->value('document_id'),
            'letter_id' => $this->student->documents()->where('document_type', 'letter')->value('document_id'),
        ])->assertOk()->assertSee('Application not submitted');
    }

    public function test_allowance_filter_and_display(): void
    {
        // Before the seeded Petrodigital deadlines (10 and 20 Dec 2026), so its positions are still open.
        $this->travelTo('2026-12-01');

        $this->get(route('student.companies.index', ['allowance' => '1000']))
            ->assertOk()
            ->assertSee('Petrodigital Solutions')
            ->assertSee('/ month')
            ->assertDontSee('Agrobotik Industries');
    }

    public function test_empty_company_search_shows_a_message(): void
    {
        $this->get(route('student.companies.index', ['q' => 'no-such-company-xyz']))
            ->assertOk()
            ->assertSee('No companies match your search');
    }

    public function test_logbook_can_be_exported_as_pdf(): void
    {
        $response = $this->get(route('student.logbook.export'));

        $response->assertOk()->assertDownload('Logbook_'.$this->student->matric_no.'.pdf');
    }

    public function test_notifications_page_lists_and_marks_read(): void
    {
        $this->student->user->appNotifications()->create(['title' => 'Hello student', 'message' => 'x', 'notif_type' => 'placement', 'is_read' => false]);

        $this->get(route('notifications.index'))->assertOk()->assertSee('Hello student');
        $this->post(route('notifications.read-all'))->assertSessionHas('status');

        $this->assertSame(0, $this->student->user->appNotifications()->where('is_read', false)->count());
    }

    public function test_notifications_back_button_returns_to_the_previous_page(): void
    {
        $notification = $this->student->user->appNotifications()->create(['title' => 'Hello student', 'message' => 'x', 'notif_type' => 'placement', 'is_read' => false]);

        $this->from(route('student.logbook.index'))->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('student.logbook.index').'"', false);

        $this->get(route('notifications.show', $notification))
            ->assertOk()
            ->assertSee('Back to notifications');

        $this->from(route('notifications.show', $notification))->get(route('notifications.index'))
            ->assertSee('href="'.route('student.logbook.index').'"', false);
    }

    public function test_notifications_back_button_falls_back_to_the_dashboard(): void
    {
        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('student.dashboard').'"', false);
    }

    public function test_company_request_is_saved_with_its_document(): void
    {
        $this->post(route('student.companies.request.store'), [
            'name' => 'Sinar Robotics Penang Sdn Bhd',
            'ssm_no' => '202301099999',
            'industry' => 'Robotics & Automation',
            'address' => 'Bayan Lepas, Penang',
            'contact_person' => 'Encik Rahman',
            'contact_email' => 'hr@sinar-penang.example.my',
            'contact_phone' => '04-555 1234',
            'document' => UploadedFile::fake()->create('offer.pdf', 100, 'application/pdf'),
            'reason' => 'They offered me a robotics internship.',
        ])->assertRedirect(route('student.companies.request.create'));

        $this->assertDatabaseHas('COMPANY_REQUEST', [
            'student_id' => $this->student->student_id,
            'company_name' => 'Sinar Robotics Penang Sdn Bhd',
            'request_status' => RequestStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('NOTIFICATION', [
            'user_id' => User::query()->where('role', UserRole::Admin)->value('user_id'),
            'notif_type' => 'company_request',
        ]);
    }

    public function test_logbook_entry_is_submitted_and_notifies_the_company_supervisor(): void
    {
        $this->post(route('student.logbook.store'), [
            'date' => '2026-11-23',
            'hours' => 7.5,
            'tasks' => 'Fixed timezone bug in leave calendar.',
            'lessons' => 'Carbon timezones',
            'action' => 'submit',
        ])->assertRedirect(route('student.logbook.index'));

        $this->assertDatabaseHas('LOGBOOK_ENTRY', [
            'placement_id' => $this->placement()->placement_id,
            'tasks_description' => 'Fixed timezone bug in leave calendar.',
            'entry_status' => LogbookStatus::Submitted->value,
        ]);
        $this->assertDatabaseHas('NOTIFICATION', [
            'user_id' => $this->placement()->companySupervisor->user_id,
            'notif_type' => 'logbook_submitted',
        ]);
    }

    public function test_returned_logbook_entry_is_updated_when_resubmitted(): void
    {
        $returned = LogbookEntry::query()
            ->where('placement_id', $this->placement()->placement_id)
            ->whereDate('entry_date', '2026-11-20')
            ->firstOrFail();

        $this->post(route('student.logbook.store'), [
            'date' => '2026-11-20',
            'hours' => 6,
            'tasks' => 'Sprint review: demoed leave module, collected feedback, updated backlog.',
            'action' => 'submit',
        ])->assertSessionHasNoErrors();

        $returned->refresh();
        $this->assertSame(LogbookStatus::Submitted, $returned->entry_status);
        $this->assertNull($returned->sv_comment);
        $this->assertSame(42, $this->placement()->logbookEntries()->count());
    }

    public function test_verified_logbook_entry_cannot_be_overwritten(): void
    {
        $this->post(route('student.logbook.store'), [
            'date' => '2026-11-18',
            'hours' => 8,
            'tasks' => 'Changed.',
            'action' => 'submit',
        ])->assertSessionHasErrors('date');
    }

    public function test_logbook_draft_does_not_need_supervisor_attention(): void
    {
        $notificationsBefore = $this->placement()->companySupervisor->user->appNotifications()->count();

        $this->post(route('student.logbook.store'), [
            'date' => '2026-11-23',
            'hours' => 4,
            'tasks' => 'Half day: documentation.',
            'action' => 'draft',
        ]);

        $this->assertDatabaseHas('LOGBOOK_ENTRY', ['tasks_description' => 'Half day: documentation.', 'entry_status' => LogbookStatus::Draft->value]);
        $this->assertSame($notificationsBefore, $this->placement()->companySupervisor->user->appNotifications()->count());
    }

    public function test_progress_report_is_submitted_to_the_faculty_supervisor(): void
    {
        $placement = $this->placement();

        $this->post(route('student.reports.store'), [
            'title' => 'Progress Report 3 – Week 9 to 12',
            'supervisor' => $placement->lecturer_id,
            'file' => UploadedFile::fake()->create('report3.pdf', 300, 'application/pdf'),
            'notes' => 'Covers the leave module.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('PROGRESS_REPORT', [
            'placement_id' => $placement->placement_id,
            'report_title' => 'Progress Report 3 – Week 9 to 12',
            'report_status' => 'submitted',
        ]);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $placement->lecturer->user_id, 'notif_type' => 'report_submitted']);
    }

    public function test_placement_change_is_blocked_while_another_is_in_progress(): void
    {
        $placement = $this->placement();

        $this->post(route('student.placement-changes.store'), [
            'type' => 'branch',
            'company' => $placement->company_id,
            'branch' => $placement->company->branches()->where('is_hq', false)->value('branch_id'),
            'effective_date' => now()->addMonth()->toDateString(),
            'justification' => 'Moving to JB.',
            'document' => UploadedFile::fake()->create('letter.pdf', 100, 'application/pdf'),
            'action' => 'submit',
        ])->assertSessionHasErrors('type');
    }

    public function test_placement_change_creates_the_first_approval_for_the_lecturer(): void
    {
        $placement = $this->placement();
        $placement->changeRequests()->update(['request_status' => RequestStatus::Rejected]);
        $newCompany = Company::query()->where('company_name', 'Petrodigital Solutions')->firstOrFail();

        $this->post(route('student.placement-changes.store'), [
            'type' => 'company',
            'company' => $newCompany->company_id,
            'branch' => $newCompany->branches()->value('branch_id'),
            'supervisor' => 'Encik Rahman',
            'effective_date' => now()->addMonth()->toDateString(),
            'justification' => 'Project moved to Petrodigital.',
            'document' => UploadedFile::fake()->create('letter.pdf', 100, 'application/pdf'),
            'action' => 'submit',
        ])->assertRedirect(route('student.placement-changes.index'));

        $changeRequest = $placement->changeRequests()->where('new_company_id', $newCompany->company_id)->latest('request_id')->firstOrFail();

        $this->assertSame(RequestStatus::Pending, $changeRequest->request_status);
        $this->assertDatabaseHas('CHANGE_APPROVAL', [
            'request_id' => $changeRequest->request_id,
            'user_id' => $placement->lecturer->user_id,
            'approver_role' => 'faculty_supervisor',
            'decision' => 'pending',
        ]);
    }

    public function test_branch_change_must_stay_in_the_same_company(): void
    {
        $other = Company::query()->where('company_name', 'BankFirst Berhad')->firstOrFail();

        $this->post(route('student.placement-changes.store'), [
            'type' => 'branch',
            'company' => $other->company_id,
            'branch' => $other->branches()->value('branch_id'),
            'effective_date' => now()->addMonth()->toDateString(),
            'justification' => 'x',
            'document' => UploadedFile::fake()->create('letter.pdf', 100, 'application/pdf'),
            'action' => 'draft',
        ])->assertSessionHasErrors('company');
    }

    public function test_student_without_a_placement_sees_empty_states(): void
    {
        $user = User::factory()->role(UserRole::Student)->create();
        Student::factory()->create(['user_id' => $user->user_id]);
        $this->actingAs($user);

        foreach (['student.dashboard', 'student.logbook.index', 'student.reports.index', 'student.placement-changes.index', 'student.applications.index', 'student.documents.index'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('student.logbook.index'))->assertSee('No placement yet')->assertDontSee('New Entry');
        $this->get(route('student.placement-changes.index'))->assertSee('No placement yet')->assertDontSee(route('student.placement-changes.create'));

        $this->post(route('student.logbook.store'), ['date' => now()->toDateString(), 'hours' => 8, 'tasks' => 'x', 'action' => 'submit'])
            ->assertRedirect(route('student.logbook.index'))
            ->assertSessionHas('error');
        $this->get(route('student.placement-changes.create'))
            ->assertRedirect(route('student.placement-changes.index'))
            ->assertSessionHas('error');
    }
}
