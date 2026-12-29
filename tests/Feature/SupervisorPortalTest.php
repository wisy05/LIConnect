<?php

namespace Tests\Feature;

use App\Enums\EvaluationStatus;
use App\Enums\LogbookStatus;
use App\Enums\UserRole;
use App\Models\CompanySupervisor;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Company Supervisor portal against the seeded demo data (Farah Lim, who
 * supervises Haziq and the completed intern Adam Rizal).
 */
class SupervisorPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private CompanySupervisor $supervisor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->supervisor = $this->signInAs(UserRole::CompanySupervisor)->companySupervisor;
    }

    private function intern(string $name): Placement
    {
        return $this->supervisor->placements()->whereHas('student', fn ($query) => $query->where('full_name', $name))->firstOrFail();
    }

    private function pendingEntry(): LogbookEntry
    {
        return $this->intern('Muhammad Haziq Darwisy')->logbookEntries()->where('entry_status', LogbookStatus::Submitted)->orderByDesc('entry_date')->firstOrFail();
    }

    private function ratings(int $score = 4): array
    {
        return array_fill_keys(['technical', 'quality', 'initiative', 'communication', 'teamwork', 'discipline', 'attitude'], $score);
    }

    public function test_dashboard_shows_the_supervisors_queue(): void
    {
        $this->get(route('supervisor.dashboard'))
            ->assertOk()
            ->assertSee('Hello, Farah')
            ->assertSee('Deployed staging server using Docker');
    }

    public function test_profile_update_is_saved(): void
    {
        $this->from(route('supervisor.profile.edit'))->put(route('supervisor.profile.update'), [
            'name' => 'Farah Lim',
            'phone' => '012-999 0000',
            'job_title' => 'Engineering Manager',
        ])->assertRedirect(route('supervisor.profile.edit'));

        $this->assertDatabaseHas('COMPANY_SUPERVISOR', [
            'company_sv_id' => $this->supervisor->company_sv_id,
            'full_name' => 'Farah Lim',
            'job_title' => 'Engineering Manager',
        ]);
    }

    public function test_supervisor_only_sees_own_interns(): void
    {
        $this->get(route('supervisor.interns.index'))
            ->assertOk()
            ->assertSee('Muhammad Haziq Darwisy')
            ->assertDontSee('Tan Mei Ling');

        $otherIntern = Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', 'Tan Mei Ling'))->firstOrFail();
        $this->get(route('supervisor.interns.show', $otherIntern->placement_id))->assertNotFound();
    }

    public function test_supervisor_can_verify_a_logbook_entry_and_the_student_is_notified(): void
    {
        $entry = $this->pendingEntry();

        $this->post(route('supervisor.logbook.verify', $entry->entry_id), ['decision' => 'verify'])
            ->assertRedirect(route('supervisor.logbook.index'));

        $entry->refresh();
        $this->assertSame(LogbookStatus::Verified, $entry->entry_status);
        $this->assertNotNull($entry->verified_at);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $entry->placement->student->user_id, 'notif_type' => 'logbook_verified']);
    }

    public function test_returning_a_logbook_entry_requires_a_comment_and_saves_it(): void
    {
        $entry = $this->pendingEntry();

        $this->post(route('supervisor.logbook.verify', $entry->entry_id), ['decision' => 'return'])
            ->assertSessionHasErrors('comment');

        $this->post(route('supervisor.logbook.verify', $entry->entry_id), ['decision' => 'return', 'comment' => 'Add the deployment steps.']);

        $entry->refresh();
        $this->assertSame(LogbookStatus::Returned, $entry->entry_status);
        $this->assertSame('Add the deployment steps.', $entry->sv_comment);
    }

    public function test_returning_a_logbook_entry_notifies_the_faculty_supervisor(): void
    {
        $entry = $this->pendingEntry();
        $lecturerUserId = $entry->placement->lecturer->user_id;

        $this->post(route('supervisor.logbook.verify', $entry->entry_id), ['decision' => 'return', 'comment' => 'Add the deployment steps.']);

        $notification = UserNotification::query()->where('user_id', $lecturerUserId)->where('notif_type', 'logbook_returned')->sole();
        $this->assertStringContainsString('Muhammad Haziq Darwisy', $notification->title);
        $this->assertSame(route('lecturer.students.logbook', ['student' => $entry->placement_id, 'entry' => $entry->entry_id], false), $notification->action_url);
    }

    public function test_verifying_a_logbook_entry_does_not_notify_the_faculty_supervisor(): void
    {
        $entry = $this->pendingEntry();
        $lecturerUserId = $entry->placement->lecturer->user_id;

        $this->post(route('supervisor.logbook.verify', $entry->entry_id), ['decision' => 'verify']);

        $this->assertDatabaseMissing('NOTIFICATION', ['user_id' => $lecturerUserId, 'notif_type' => 'logbook_verified']);
        $this->assertDatabaseMissing('NOTIFICATION', ['user_id' => $lecturerUserId, 'notif_type' => 'logbook_returned']);
    }

    public function test_bulk_verification_only_touches_pending_entries_of_own_interns(): void
    {
        $pending = $this->intern('Muhammad Haziq Darwisy')->logbookEntries()->where('entry_status', LogbookStatus::Submitted)->pluck('entry_id');
        $foreign = LogbookEntry::factory()->create();

        $this->post(route('supervisor.logbook.verify-many'), ['entries' => [...$pending, $foreign->entry_id]])
            ->assertRedirect(route('supervisor.logbook.index'))
            ->assertSessionHas('status', $pending->count().' logbook entries verified.');

        $this->assertSame(0, $this->intern('Muhammad Haziq Darwisy')->logbookEntries()->where('entry_status', LogbookStatus::Submitted)->count());
        $this->assertSame(LogbookStatus::Submitted, $foreign->fresh()->entry_status);
    }

    public function test_bulk_verification_requires_a_selection(): void
    {
        $this->post(route('supervisor.logbook.verify-many'))->assertSessionHasErrors('entries');
    }

    public function test_cannot_verify_another_supervisors_entry(): void
    {
        $foreign = LogbookEntry::factory()->create();

        $this->post(route('supervisor.logbook.verify', $foreign->entry_id), ['decision' => 'verify'])->assertNotFound();
    }

    public function test_notifications_back_button_returns_to_the_previous_page(): void
    {
        $this->from(route('supervisor.logbook.index'))->get(route('supervisor.notifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('supervisor.logbook.index').'"', false);

        $notification = $this->supervisor->user->appNotifications()->latest('notification_id')->firstOrFail();

        $this->from(route('notifications.show', $notification))->get(route('supervisor.notifications.index'))
            ->assertSee('href="'.route('supervisor.logbook.index').'"', false);
    }

    public function test_mark_all_notifications_read(): void
    {
        $this->post(route('supervisor.notifications.read-all'))->assertRedirect(route('supervisor.notifications.index'));

        $this->assertSame(0, $this->supervisor->user->appNotifications()->where('is_read', false)->count());
    }

    public function test_evaluation_draft_is_saved_and_can_be_resumed(): void
    {
        $adam = $this->intern('Adam Rizal');

        $this->post(route('supervisor.evaluations.store', $adam->placement_id), [
            'action' => 'draft',
            'ratings' => ['technical' => 4, 'quality' => 5],
            'strengths' => 'Strong debugging skills.',
        ])->assertRedirect(route('supervisor.evaluations.create', $adam->placement_id));

        $this->assertDatabaseHas('PERFORMANCE_EVALUATION', ['placement_id' => $adam->placement_id, 'evaluation_status' => EvaluationStatus::Draft->value]);
        $this->get(route('supervisor.evaluations.create', $adam->placement_id))->assertSee('Strong debugging skills.');
    }

    public function test_submitting_an_evaluation_requires_every_rating(): void
    {
        $this->post(route('supervisor.evaluations.store', $this->intern('Adam Rizal')->placement_id), [
            'action' => 'submit',
            'ratings' => ['technical' => 4],
        ])->assertSessionHasErrors(['ratings.quality', 'ratings.attitude', 'strengths', 'improvements', 'job_offer']);
    }

    public function test_submitted_evaluation_stores_score_and_criteria_and_notifies_the_lecturer(): void
    {
        $adam = $this->intern('Adam Rizal');

        $this->post(route('supervisor.evaluations.store', $adam->placement_id), [
            'action' => 'submit',
            'ratings' => array_merge($this->ratings(4), ['quality' => 5]),
            'strengths' => 'Takes ownership.',
            'improvements' => 'More documentation.',
            'job_offer' => 'full-time',
        ])->assertRedirect(route('supervisor.evaluations.index'));

        $evaluation = $adam->evaluations()->with('scores')->firstOrFail();
        $this->assertSame(EvaluationStatus::Submitted, $evaluation->evaluation_status);
        $this->assertSame(83.0, (float) $evaluation->performance_score);
        $this->assertCount(7, $evaluation->scores);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $adam->lecturer->user_id, 'notif_type' => 'evaluation_submitted']);

        $this->get(route('supervisor.evaluations.create', $adam->placement_id))->assertRedirect(route('supervisor.evaluations.show', $adam->placement_id));
        $this->post(route('supervisor.evaluations.store', $adam->placement_id), ['action' => 'draft'])->assertForbidden();
    }

    public function test_final_evaluation_cannot_be_submitted_before_the_window_opens(): void
    {
        $haziq = $this->intern('Muhammad Haziq Darwisy');

        $this->post(route('supervisor.evaluations.store', $haziq->placement_id), [
            'action' => 'submit',
            'ratings' => $this->ratings(),
            'strengths' => 'x',
            'improvements' => 'y',
            'job_offer' => 'maybe',
        ])->assertSessionHasErrors('action');
    }

    public function test_cannot_evaluate_another_supervisors_intern(): void
    {
        $other = Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', 'Tan Mei Ling'))->firstOrFail();

        $this->get(route('supervisor.evaluations.create', $other->placement_id))->assertNotFound();
    }
}
