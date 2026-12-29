<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\LogbookStatus;
use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VisitMode;
use App\Enums\VisitStatus;
use App\Models\ChangeApproval;
use App\Models\ExpenseClaim;
use App\Models\FacultySupervisor;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\ProgressReport;
use App\Models\SupervisorVisit;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\ClaimPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Lecturer portal against the seeded demo data (Dr. Safiza Kamal, who
 * supervises Haziq, Adam and the LecturerCaseloadSeeder students).
 */
class LecturerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private FacultySupervisor $lecturer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->lecturer = $this->signInAs(UserRole::FacultySupervisor)->lecturer;
    }

    private function student(string $name): Placement
    {
        return $this->lecturer->placements()->whereHas('student', fn ($query) => $query->where('full_name', $name))->firstOrFail();
    }

    private function pendingReport(string $name): ProgressReport
    {
        return $this->student($name)->progressReports()->where('report_status', ReportStatus::Submitted)->firstOrFail();
    }

    private function pendingChangeRequest(): PlacementChangeRequest
    {
        return $this->student('Ravi Kumar')->changeRequests()->where('request_status', RequestStatus::Pending)->firstOrFail();
    }

    private function completedPhysicalVisit(): SupervisorVisit
    {
        $this->post(route('lecturer.visits.store'), [
            'student' => $this->student('Ravi Kumar')->placement_id,
            'mode' => 'physical',
            'visit_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        return SupervisorVisit::query()->latest('visit_id')->firstOrFail();
    }

    public function test_dashboard_lists_the_lecturers_students(): void
    {
        $this->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('Selamat pagi, Dr. Safiza')
            ->assertSee('Aina Sofea')
            ->assertSee('RM 420');
    }

    public function test_profile_update_is_saved(): void
    {
        $this->from(route('lecturer.profile.edit'))->put(route('lecturer.profile.update'), [
            'name' => 'Dr. Safiza binti Kamal',
            'phone' => '06-270 2411',
            'office' => 'Block B, Level 2',
        ])->assertRedirect(route('lecturer.profile.edit'))->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('FACULTY_SUPERVISOR', [
            'lecturer_id' => $this->lecturer->lecturer_id,
            'full_name' => 'Dr. Safiza binti Kamal',
            'office' => 'Block B, Level 2',
        ]);
    }

    public function test_students_can_be_filtered_and_exported(): void
    {
        $this->get(route('lecturer.students.index', ['state' => 'Penang']))
            ->assertOk()
            ->assertSee('Ravi Kumar')
            ->assertDontSee('Aina Sofea');

        $response = $this->get(route('lecturer.students.export'));

        $response->assertOk()->assertDownload('my-students.csv');
        $this->assertStringContainsString('Muhammad Haziq Darwisy', $response->streamedContent());
    }

    public function test_student_detail_shows_the_placement(): void
    {
        $this->get(route('lecturer.students.show', $this->student('Ravi Kumar')->placement_id))
            ->assertOk()
            ->assertSee('Kraftwerk Automation')
            ->assertSee('Kulim Hi-Tech, Kedah');
    }

    public function test_student_detail_shows_the_submitted_company_evaluation(): void
    {
        $this->get(route('lecturer.students.show', $this->student('Nurul Ain')->placement_id))
            ->assertOk()
            ->assertSee('Grade A-')
            ->assertSee('89')
            ->assertSee('Technical knowledge &amp; skills', false)
            ->assertSee('Yes – full-time offer')
            ->assertSee('Quick learner')
            ->assertDontSee('Waiting for the company supervisor');
    }

    public function test_student_detail_hides_a_draft_company_evaluation(): void
    {
        $placement = $this->student('Nurul Ain');
        $placement->evaluations()->update(['evaluation_status' => 'draft']);

        $this->get(route('lecturer.students.show', $placement->placement_id))
            ->assertOk()
            ->assertSee('Waiting for the company supervisor to submit the evaluation.')
            ->assertDontSee('Grade A-');
    }

    public function test_students_of_other_lecturers_are_not_found(): void
    {
        $other = Placement::query()->where('lecturer_id', '!=', $this->lecturer->lecturer_id)->firstOrFail();

        $this->get(route('lecturer.students.show', $other->placement_id))->assertNotFound();
    }

    public function test_approving_a_report_saves_the_review_and_notifies_the_student(): void
    {
        $report = $this->pendingReport('Ravi Kumar');

        $this->post(route('lecturer.reports.review', $report->report_id), ['decision' => 'approve', 'feedback' => 'Great work.'])
            ->assertRedirect(route('lecturer.reports.index', ['report' => $report->report_id]))
            ->assertSessionHas('status', 'Progress report approved.');

        $this->assertDatabaseHas('PROGRESS_REPORT', ['report_id' => $report->report_id, 'report_status' => 'approved', 'lecturer_feedback' => 'Great work.']);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $report->placement->student->user_id, 'notif_type' => 'report_reviewed', 'reference_id' => $report->report_id]);
    }

    public function test_returning_a_report_requires_feedback(): void
    {
        $this->post(route('lecturer.reports.review', $this->pendingReport('Aina Sofea')->report_id), ['decision' => 'return'])
            ->assertSessionHasErrors('feedback');
    }

    public function test_reviewed_reports_list_shows_every_review_with_its_week(): void
    {
        $this->get(route('lecturer.reports.index'))
            ->assertOk()
            ->assertSee('Muhammad Haziq Darwisy – Report 1')
            ->assertSee('Nur Iman – Report 2')
            ->assertSee('Week 1–4 · Reviewed')
            ->assertSee('Week 5–8 · Reviewed');
    }

    public function test_reports_can_be_filtered_by_report_week_decision_and_student(): void
    {
        $this->get(route('lecturer.reports.index', ['slot' => 2]))
            ->assertOk()
            ->assertSee('Aina Sofea – Report 2')
            ->assertDontSee('Aina Sofea – Report 1')
            ->assertDontSee('Aina Sofea – Report 3');

        $this->get(route('lecturer.reports.index', ['slot' => 3]))
            ->assertSee('Ravi Kumar – Report 3')
            ->assertDontSee('Ravi Kumar – Report 2');

        $returned = $this->pendingReport('Nur Iman');
        $this->post(route('lecturer.reports.review', $returned->report_id), ['decision' => 'return', 'feedback' => 'Fix it.']);

        $this->get(route('lecturer.reports.index', ['status' => 'returned']))
            ->assertSee('Nur Iman – Report 3')
            ->assertDontSee('Aina Sofea – Report 1');

        $this->get(route('lecturer.reports.index', ['q' => 'ravi']))
            ->assertSee('Ravi Kumar – Report 1')
            ->assertDontSee('Aina Sofea – Report 1');

        $this->get(route('lecturer.reports.index', ['q' => 'nobody-matches']))
            ->assertSee('No reviewed reports match these filters.')
            ->assertSee('Clear filters');
    }

    public function test_selecting_a_report_keeps_the_filters(): void
    {
        $report = $this->student('Aina Sofea')->progressReports()->orderBy('report_id')->skip(1)->firstOrFail();

        $this->get(route('lecturer.reports.index', ['slot' => 2]))
            ->assertSee(route('lecturer.reports.index', ['slot' => 2, 'report' => $report->report_id]));
    }

    public function test_reviewed_reports_cannot_be_reviewed_again(): void
    {
        $approved = $this->student('Ravi Kumar')->progressReports()->where('report_status', ReportStatus::Approved)->firstOrFail();

        $this->post(route('lecturer.reports.review', $approved->report_id), ['decision' => 'return', 'feedback' => 'Late change'])
            ->assertRedirect(route('lecturer.reports.index', ['report' => $approved->report_id]))
            ->assertSessionHas('error', $approved->report_title.' has already been reviewed (approved). No changes were made.');

        $this->assertSame(ReportStatus::Approved, $approved->fresh()->report_status);
    }

    public function test_returning_a_report_twice_saves_once_and_explains_the_second_click(): void
    {
        $report = $this->pendingReport('Ravi Kumar');
        $payload = ['decision' => 'return', 'feedback' => 'Add the PLC wiring diagram.'];

        $this->post(route('lecturer.reports.review', $report->report_id), $payload)
            ->assertSessionHas('status', 'Progress report returned to the student for revision.');

        $this->post(route('lecturer.reports.review', $report->report_id), $payload)
            ->assertRedirect(route('lecturer.reports.index', ['report' => $report->report_id]))
            ->assertSessionHas('error');

        $this->assertSame(ReportStatus::Returned, $report->fresh()->report_status);
        $this->assertSame('Add the PLC wiring diagram.', $report->fresh()->lecturer_feedback);
        $this->assertSame(1, UserNotification::query()->where('notif_type', 'report_reviewed')->where('reference_id', $report->report_id)->count());
    }

    public function test_reports_of_other_lecturers_are_still_not_found(): void
    {
        $other = ProgressReport::query()
            ->whereHas('placement', fn ($query) => $query->where('lecturer_id', '!=', $this->lecturer->lecturer_id))
            ->first() ?? ProgressReport::factory()->create([
                'placement_id' => Placement::factory()->create()->placement_id,
            ]);

        $this->post(route('lecturer.reports.review', $other->report_id), ['decision' => 'approve'])->assertNotFound();
    }

    public function test_approving_a_change_request_forwards_it_to_the_admin(): void
    {
        $changeRequest = $this->pendingChangeRequest();

        $this->post(route('lecturer.change-requests.decide', $changeRequest->request_id), ['decision' => 'approve', 'remarks' => 'Supported.'])
            ->assertRedirect(route('lecturer.change-requests.index', ['request' => $changeRequest->request_id]))
            ->assertSessionHas('status', 'Change request approved and forwarded to the LI administrator.');

        $this->assertDatabaseHas('CHANGE_APPROVAL', ['request_id' => $changeRequest->request_id, 'approver_role' => 'faculty_supervisor', 'decision' => 'approved', 'remarks' => 'Supported.']);
        $this->assertDatabaseHas('CHANGE_APPROVAL', ['request_id' => $changeRequest->request_id, 'approver_role' => 'admin', 'decision' => 'pending', 'user_id' => User::query()->where('role', UserRole::Admin)->value('user_id')]);
        $this->assertSame(RequestStatus::Pending, $changeRequest->fresh()->request_status);
    }

    public function test_rejecting_a_change_request_requires_remarks_and_closes_it(): void
    {
        $changeRequest = $this->pendingChangeRequest();

        $this->post(route('lecturer.change-requests.decide', $changeRequest->request_id), ['decision' => 'reject'])
            ->assertSessionHasErrors('remarks');

        $this->post(route('lecturer.change-requests.decide', $changeRequest->request_id), ['decision' => 'reject', 'remarks' => 'Not now.'])
            ->assertSessionHas('status', 'Change request rejected.');

        $this->assertSame(RequestStatus::Rejected, $changeRequest->fresh()->request_status);
        $this->assertSame(0, ChangeApproval::query()->where('request_id', $changeRequest->request_id)->where('approver_role', 'admin')->count());
    }

    public function test_online_visit_requires_a_meeting_link_and_reopens_the_modal(): void
    {
        $this->post(route('lecturer.visits.store'), [
            'student' => $this->student('Aina Sofea')->placement_id,
            'mode' => 'online',
            'visit_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('lecturer.visits.index').'#record-visit')
            ->assertSessionHasErrors('meeting_link');
    }

    public function test_future_visit_is_scheduled_with_the_return_distance(): void
    {
        $placement = $this->student('Ravi Kumar');

        $this->post(route('lecturer.visits.store'), [
            'student' => $placement->placement_id,
            'mode' => 'physical',
            'visit_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'notes' => 'Meet company supervisor.',
        ])->assertRedirect(route('lecturer.visits.index'))->assertSessionHas('status', 'Supervision visit saved.');

        $visit = SupervisorVisit::query()->latest('visit_id')->firstOrFail();
        $this->assertSame($placement->placement_id, $visit->placement_id);
        $this->assertSame(VisitStatus::Scheduled, $visit->visit_status);
        $this->assertSame(VisitMode::Physical, $visit->visit_mode);
        $this->assertSame('760.0', $visit->distance_km);
    }

    public function test_visits_cannot_be_recorded_for_other_lecturers_students(): void
    {
        $other = Placement::query()->where('lecturer_id', '!=', $this->lecturer->lecturer_id)->firstOrFail();

        $this->post(route('lecturer.visits.store'), [
            'student' => $other->placement_id,
            'mode' => 'physical',
            'visit_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('student');
    }

    public function test_a_past_scheduled_physical_visit_can_be_completed_and_then_claimed(): void
    {
        $visit = SupervisorVisit::create([
            'placement_id' => $this->student('Ravi Kumar')->placement_id,
            'lecturer_id' => $this->lecturer->lecturer_id,
            'visit_date' => now()->subDay(),
            'visit_mode' => VisitMode::Physical,
            'visit_status' => VisitStatus::Scheduled,
        ]);

        $this->get(route('lecturer.visits.index'))->assertSee('Mark as completed');

        $this->from(route('lecturer.visits.index'))
            ->post(route('lecturer.visits.complete', $visit->visit_id))
            ->assertRedirect(route('lecturer.visits.index'))
            ->assertSessionHas('status', 'Visit marked as completed. You can now claim it under Expense Claims.');

        $visit->refresh();
        $this->assertSame(VisitStatus::Completed, $visit->visit_status);
        $this->assertSame('760.0', $visit->distance_km);

        $this->get(route('lecturer.visits.index'))->assertSee(route('lecturer.claims.create', ['visit' => $visit->visit_id]), false);
        $this->get(route('lecturer.claims.create', ['visit' => $visit->visit_id]))->assertOk()->assertSee('Ravi Kumar');
    }

    public function test_planned_box_counts_only_upcoming_visits_and_flags_past_ones(): void
    {
        $this->lecturer->visits()->where('visit_status', VisitStatus::Scheduled)->update(['visit_date' => now()->subDays(2)]);

        $this->get(route('lecturer.visits.index'))->assertSee('3 past visits to mark completed');

        $next = now()->addDays(5)->setTime(9, 30);
        SupervisorVisit::create([
            'placement_id' => $this->student('Ravi Kumar')->placement_id,
            'lecturer_id' => $this->lecturer->lecturer_id,
            'visit_date' => $next,
            'visit_mode' => VisitMode::Online,
            'visit_status' => VisitStatus::Scheduled,
        ]);

        $this->get(route('lecturer.visits.index'))->assertSee('Next: '.$next->format('d M, g:i A').' · 3 to mark completed');
        $this->get(route('lecturer.dashboard'))->assertSee('Ravi Kumar – online visit');
    }

    public function test_future_visits_cannot_be_marked_as_completed(): void
    {
        $visit = SupervisorVisit::create([
            'placement_id' => $this->student('Ravi Kumar')->placement_id,
            'lecturer_id' => $this->lecturer->lecturer_id,
            'visit_date' => now()->addWeek(),
            'visit_mode' => VisitMode::Physical,
            'visit_status' => VisitStatus::Scheduled,
        ]);

        $this->from(route('lecturer.visits.index'))
            ->post(route('lecturer.visits.complete', $visit->visit_id))
            ->assertSessionHas('error');

        $this->assertSame(VisitStatus::Scheduled, $visit->fresh()->visit_status);
    }

    public function test_other_lecturers_visits_cannot_be_completed(): void
    {
        $other = SupervisorVisit::query()->where('lecturer_id', '!=', $this->lecturer->lecturer_id)->firstOrFail();
        $other->update(['visit_status' => VisitStatus::Scheduled, 'visit_date' => now()->subDay()]);

        $this->post(route('lecturer.visits.complete', $other->visit_id))->assertNotFound();
        $this->assertSame(VisitStatus::Scheduled, $other->fresh()->visit_status);
    }

    public function test_claim_can_be_saved_as_draft_and_then_submitted(): void
    {
        Storage::fake('local');
        $visit = $this->completedPhysicalVisit();

        $this->post(route('lecturer.claims.store'), [
            'action' => 'draft',
            'visit' => $visit->visit_id,
            'items' => [['type' => 'toll', 'details' => 'Ayer Keroh ⇄ Juru', 'amount' => '74.40']],
        ])->assertRedirect(route('lecturer.claims.create', ['visit' => $visit->visit_id]))
            ->assertSessionHas('status', 'Claim saved as draft.');

        $claim = ExpenseClaim::query()->where('visit_id', $visit->visit_id)->firstOrFail();
        $this->assertSame(ClaimStatus::Draft, $claim->claim_status);

        $this->post(route('lecturer.claims.store'), [
            'action' => 'submit',
            'visit' => $visit->visit_id,
            'items' => [
                ['type' => 'toll', 'details' => 'Ayer Keroh ⇄ Juru', 'amount' => '74.40'],
                ['type' => 'meals', 'details' => 'Lunch allowance', 'amount' => '30.00'],
            ],
            'receipts' => [UploadedFile::fake()->create('toll.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('meal.jpg')],
            'remarks' => 'Two receipts attached.',
        ])->assertRedirect(route('lecturer.claims.index', ['claim' => $claim->claim_id]))
            ->assertSessionHas('status', 'Claim submitted for admin review.');

        $claim->refresh();
        $this->assertSame(1, ExpenseClaim::query()->where('visit_id', $visit->visit_id)->count());
        $this->assertSame(ClaimStatus::Pending, $claim->claim_status);
        $this->assertSame('370.40', $claim->claim_amount);
        $this->assertSame(3, $claim->items()->count());
        $this->assertSame(2, $claim->items()->whereNotNull('receipt_path')->count());
        $this->assertDatabaseHas('NOTIFICATION', ['notif_type' => 'claim', 'reference_id' => $claim->claim_id]);
    }

    public function test_submitting_a_claim_requires_receipts(): void
    {
        $this->post(route('lecturer.claims.store'), [
            'action' => 'submit',
            'visit' => $this->completedPhysicalVisit()->visit_id,
        ])->assertSessionHasErrors('receipts');
    }

    public function test_claim_above_the_state_capping_cannot_be_submitted(): void
    {
        $visit = $this->completedPhysicalVisit();
        $cap = ClaimPolicy::capForBranch($visit->placement->branch);

        $this->post(route('lecturer.claims.store'), [
            'action' => 'submit',
            'visit' => $visit->visit_id,
            'items' => [['type' => 'accommodation', 'details' => 'Hotel', 'amount' => (string) ($cap + 1)]],
            'receipts' => [UploadedFile::fake()->create('hotel.pdf', 100, 'application/pdf')],
        ])->assertSessionHasErrors(['items' => sprintf('The claim total (%s) exceeds the %d claim capping for %s (%s).',
            ClaimPolicy::format(ClaimPolicy::mileage((float) $visit->distance_km) + $cap + 1),
            ClaimPolicy::CAPPING_YEAR,
            $visit->placement->branch->state,
            ClaimPolicy::format($cap),
        )]);
    }

    public function test_claim_within_the_state_capping_can_be_submitted(): void
    {
        $visit = $this->completedPhysicalVisit();
        $cap = ClaimPolicy::capForBranch($visit->placement->branch);
        $room = $cap - ClaimPolicy::mileage((float) $visit->distance_km);

        $this->post(route('lecturer.claims.store'), [
            'action' => 'submit',
            'visit' => $visit->visit_id,
            'items' => [['type' => 'accommodation', 'details' => 'Hotel', 'amount' => (string) $room]],
            'receipts' => [UploadedFile::fake()->create('hotel.pdf', 100, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('EXPENSE_CLAIM', ['visit_id' => $visit->visit_id, 'claim_status' => ClaimStatus::Pending->value]);
    }

    public function test_visits_in_melaka_cannot_be_claimed(): void
    {
        $visit = $this->completedPhysicalVisit();
        $visit->placement->branch->update(['state' => 'Melaka', 'branch_name' => 'Ayer Keroh branch', 'address' => 'Ayer Keroh, Melaka']);

        $this->post(route('lecturer.claims.store'), [
            'action' => 'submit',
            'visit' => $visit->visit_id,
            'items' => [['type' => 'parking', 'details' => 'Parking', 'amount' => '5']],
            'receipts' => [UploadedFile::fake()->create('parking.pdf', 100, 'application/pdf')],
        ])->assertSessionHasErrors(['items' => 'Visits in Melaka cannot be claimed (claim capping 2026: RM 0).']);
    }

    public function test_visits_with_a_submitted_claim_cannot_be_claimed_again(): void
    {
        $claimed = ExpenseClaim::query()->where('claim_status', ClaimStatus::Pending)->firstOrFail();

        $this->post(route('lecturer.claims.store'), [
            'action' => 'draft',
            'visit' => $claimed->visit_id,
        ])->assertSessionHasErrors('visit');
    }

    public function test_claims_page_shows_the_selected_claim(): void
    {
        $paid = ExpenseClaim::query()->where('payment_reference', 'PV-2026-11-0301')->firstOrFail();

        $this->get(route('lecturer.claims.index', ['claim' => $paid->claim_id]))
            ->assertOk()
            ->assertSee($paid->reference())
            ->assertSee('PV-2026-11-0301');
    }

    public function test_logbook_page_shows_entries_with_the_supervisors_comment(): void
    {
        $placement = $this->student('Muhammad Haziq Darwisy');
        $returned = LogbookEntry::factory()->create([
            'placement_id' => $placement->placement_id,
            'entry_date' => '2026-11-27',
            'tasks_description' => 'Wrote the API integration notes',
            'entry_status' => LogbookStatus::Returned,
            'sv_comment' => 'Please describe the endpoints you tested.',
        ]);

        $this->get(route('lecturer.students.logbook', ['student' => $placement->placement_id, 'entry' => $returned->entry_id]))
            ->assertOk()
            ->assertSee('Wrote the API integration notes')
            ->assertSee('Please describe the endpoints you tested.')
            ->assertSee('Supervisor comment');
    }

    public function test_logbook_page_filters_by_status_and_hides_drafts(): void
    {
        $placement = $this->student('Muhammad Haziq Darwisy');
        LogbookEntry::factory()->create(['placement_id' => $placement->placement_id, 'tasks_description' => 'Unique verified task', 'entry_status' => LogbookStatus::Verified, 'verified_at' => now()]);
        LogbookEntry::factory()->create(['placement_id' => $placement->placement_id, 'tasks_description' => 'Unique draft task', 'entry_status' => LogbookStatus::Draft]);

        $this->get(route('lecturer.students.logbook', ['student' => $placement->placement_id, 'status' => 'returned']))
            ->assertOk()
            ->assertDontSee('Unique verified task');

        $this->get(route('lecturer.students.logbook', ['student' => $placement->placement_id, 'status' => 'verified']))
            ->assertOk()
            ->assertSee('Unique verified task');

        $this->get(route('lecturer.students.logbook', $placement->placement_id))
            ->assertOk()
            ->assertDontSee('Unique draft task');
    }

    public function test_logbook_of_another_lecturers_student_is_not_found(): void
    {
        $other = Placement::query()->where('lecturer_id', '!=', $this->lecturer->lecturer_id)->firstOrFail();

        $this->get(route('lecturer.students.logbook', $other->placement_id))->assertNotFound();
    }

    public function test_student_page_shows_the_latest_supervisor_updates(): void
    {
        $placement = $this->student('Muhammad Haziq Darwisy');
        LogbookEntry::factory()->create([
            'placement_id' => $placement->placement_id,
            'entry_status' => LogbookStatus::Verified,
            'verified_at' => now()->addMinute(),
            'sv_comment' => 'Great progress on the dashboard.',
        ]);

        $this->get(route('lecturer.students.show', $placement->placement_id))
            ->assertOk()
            ->assertSee('Latest supervisor updates')
            ->assertSee('Great progress on the dashboard.')
            ->assertSee(route('lecturer.students.logbook', $placement->placement_id));
    }
}
