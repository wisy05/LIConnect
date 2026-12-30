<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ClaimStatus;
use App\Enums\PlacementStatus;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\ChangeApproval;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\ExpenseClaim;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Models\PlacementChangeRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\ClaimPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * LI Administrator console against the seeded demo data (Ameer Ashraf).
 */
class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->signInAs(UserRole::Admin);
    }

    private function placementOf(string $name): Placement
    {
        return Placement::query()->whereHas('student', fn ($query) => $query->where('full_name', $name))->latest('placement_id')->firstOrFail();
    }

    /**
     * The demo admin manages FTMK only; these tests act as an admin of every faculty.
     */
    private function manageEveryFaculty(): void
    {
        $this->admin->administrator->update(['faculty' => null]);
    }

    private function companyRequest(string $name): CompanyRequest
    {
        return CompanyRequest::query()->where('company_name', $name)->firstOrFail();
    }

    private function pendingClaim(): ExpenseClaim
    {
        return ExpenseClaim::query()->where('claim_status', ClaimStatus::Pending)->orderBy('claim_id')->firstOrFail();
    }

    public function test_dashboard_counts_the_work_queue(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Placement approvals')
            ->assertSee('Placement change PCR-2026-002 approved by lecturer');
    }

    public function test_admin_can_create_a_student_account_and_a_reset_link_is_sent(): void
    {
        Notification::fake();

        $this->post(route('admin.users.store'), [
            'name' => 'Nur Balqis',
            'email' => 'b032410999@student.utem.edu.my',
            'role' => 'student',
            'identifier' => 'b032410999',
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'b032410999@student.utem.edu.my')->firstOrFail();
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertDatabaseHas('STUDENT', ['user_id' => $user->user_id, 'matric_no' => 'B032410999', 'full_name' => 'Nur Balqis', 'faculty' => 'FTMK']);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_faculty_admin_cannot_create_accounts_for_another_faculty(): void
    {
        $this->post(route('admin.users.store'), [
            'name' => 'Dr. Aisyah Kamarudin',
            'email' => 'aisyah.fptt@utem.example.my',
            'role' => 'faculty_supervisor',
            'faculty' => 'FPTT',
            'status' => 'active',
        ])->assertSessionHasErrors('faculty');

        $csv = UploadedFile::fake()->createWithContent('users.csv', "Dr. Lina,lina@utem.example.my,lecturer,FTKM\n");

        $this->post(route('admin.users.import'), ['file' => $csv])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('USER_ACCOUNT', ['email' => 'lina@utem.example.my']);
    }

    public function test_faculty_admin_only_sees_and_manages_accounts_of_their_faculty(): void
    {
        $other = FacultySupervisor::query()->where('full_name', 'Ts. Kamal Ariffin')->firstOrFail();

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Dr. Safiza Kamal')
            ->assertDontSee('Ts. Kamal Ariffin');

        $this->get(route('admin.users.edit', $other->user_id))->assertNotFound();
        $this->post(route('admin.users.reset-password', $other->user_id))->assertNotFound();
    }

    public function test_student_accounts_need_a_unique_matric_no(): void
    {
        $this->post(route('admin.users.store'), [
            'name' => 'Copy',
            'email' => 'copy@student.utem.edu.my',
            'role' => 'student',
            'identifier' => 'B032520043',
            'status' => 'active',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_company_accounts_cannot_be_created_from_the_user_form(): void
    {
        $this->post(route('admin.users.store'), [
            'name' => 'Some Company',
            'email' => 'hr@some.example.my',
            'role' => 'company',
            'status' => 'active',
        ])->assertSessionHasErrors('role');
    }

    public function test_admin_can_update_and_suspend_a_user(): void
    {
        $this->manageEveryFaculty();
        $lecturer = FacultySupervisor::query()->where('full_name', 'Pn. Rosmiza')->firstOrFail();

        $this->put(route('admin.users.update', $lecturer->user_id), [
            'name' => 'Pn. Rosmiza binti Ahmad',
            'email' => $lecturer->user->email,
            'faculty' => 'FTKIP',
            'status' => 'suspended',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('Pn. Rosmiza binti Ahmad', $lecturer->fresh()->full_name);
        $this->assertSame('FTKIP', $lecturer->fresh()->faculty);
        $this->assertSame(AccountStatus::Suspended, $lecturer->user->fresh()->account_status);
    }

    public function test_admin_cannot_suspend_their_own_account(): void
    {
        $this->put(route('admin.users.update', $this->admin), [
            'name' => 'Ameer Ashraf',
            'email' => $this->admin->email,
            'status' => 'suspended',
        ])->assertSessionHasErrors('status');
    }

    public function test_suspended_account_can_be_activated(): void
    {
        $suspended = User::query()->where('account_status', AccountStatus::Suspended)->firstOrFail();

        $this->post(route('admin.users.activate', $suspended))->assertSessionHas('status');

        $this->assertSame(AccountStatus::Active, $suspended->fresh()->account_status);
    }

    public function test_users_can_be_filtered_by_role_and_search(): void
    {
        $this->get(route('admin.users.index', ['role' => 'faculty_supervisor', 'q' => 'Safiza']))
            ->assertOk()
            ->assertSee('Dr. Safiza Kamal')
            ->assertDontSee('Muhammad Haziq Darwisy');
    }

    public function test_users_can_be_searched_by_company_supervisor_name(): void
    {
        $this->get(route('admin.users.index', ['q' => 'Farah Lim']))
            ->assertOk()
            ->assertSee('farah.lim@nexora.example.my')
            ->assertDontSee('kavitha@nexora.example.my');
    }

    public function test_csv_import_creates_every_valid_row(): void
    {
        Notification::fake();
        $this->manageEveryFaculty();
        $csv = UploadedFile::fake()->createWithContent('users.csv', "name,email,role,matric\nAli Bakar,b032410801@student.utem.edu.my,student,B032410801\nDr. Lina,lina@utem.example.my,lecturer,ftkm\n");

        $this->post(route('admin.users.import'), ['file' => $csv])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('STUDENT', ['matric_no' => 'B032410801', 'full_name' => 'Ali Bakar']);
        $this->assertDatabaseHas('FACULTY_SUPERVISOR', ['full_name' => 'Dr. Lina', 'faculty' => 'FTKM']);
    }

    public function test_admin_of_every_faculty_can_create_a_lecturer_of_any_faculty(): void
    {
        Notification::fake();
        $this->manageEveryFaculty();

        $this->post(route('admin.users.store'), [
            'name' => 'Dr. Aisyah Kamarudin',
            'email' => 'aisyah.fptt@utem.example.my',
            'role' => 'faculty_supervisor',
            'faculty' => 'FPTT',
            'status' => 'active',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('FACULTY_SUPERVISOR', ['full_name' => 'Dr. Aisyah Kamarudin', 'faculty' => 'FPTT']);
    }

    public function test_lecturers_need_a_valid_faculty(): void
    {
        $this->manageEveryFaculty();
        $this->post(route('admin.users.store'), [
            'name' => 'Dr. X',
            'email' => 'x@utem.example.my',
            'role' => 'faculty_supervisor',
            'status' => 'active',
        ])->assertSessionHasErrors('faculty');

        $csv = UploadedFile::fake()->createWithContent('users.csv', "Dr. Y,y@utem.example.my,lecturer,FKXX\n");

        $this->post(route('admin.users.import'), ['file' => $csv])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('USER_ACCOUNT', ['email' => 'y@utem.example.my']);
    }

    public function test_lecturers_from_every_faculty_are_seeded_and_assignable(): void
    {
        $this->assertSame(7, FacultySupervisor::query()->distinct()->count('faculty'));

        $this->get(route('admin.assignments.index'))
            ->assertOk()
            ->assertSee('Dr. Safiza Kamal')
            ->assertDontSee('Ts. Kamal Ariffin');

        $this->manageEveryFaculty();

        $this->get(route('admin.assignments.index'))
            ->assertOk()
            ->assertSee('Ts. Kamal Ariffin');
    }

    public function test_csv_import_with_an_invalid_row_imports_nothing(): void
    {
        $csv = UploadedFile::fake()->createWithContent('users.csv', "Ali Bakar,b032410801@student.utem.edu.my,student,B032410801\nNo Email,,student,B032410802\n");

        $this->post(route('admin.users.import'), ['file' => $csv])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('STUDENT', ['matric_no' => 'B032410801']);
    }

    public function test_faculty_admin_cannot_open_company_requests_of_another_faculty(): void
    {
        $companyRequest = CompanyRequest::query()->whereHas('student', fn ($query) => $query->where('faculty', '!=', 'FTMK'))->firstOrFail();

        $this->get(route('admin.company-requests.show', $companyRequest))->assertNotFound();
        $this->post(route('admin.company-requests.decide', $companyRequest), ['decision' => 'reject', 'remarks' => 'No.'])->assertNotFound();
    }

    public function test_admin_can_add_a_company_with_branches_and_an_invited_hr_account(): void
    {
        Mail::fake();
        $this->manageEveryFaculty();
        $source = $this->companyRequest('Kopi Digital Enterprise');

        $this->post(route('admin.companies.store'), [
            'source' => (string) $source->company_request_id,
            'name' => 'Kopi Digital Enterprise',
            'ssm_no' => '002998877-W',
            'industry' => 'E-commerce',
            'address' => 'Jalan Sultan Yahya Petra, Kota Bharu, Kelantan',
            'email' => 'hr@kopidigital.example.my',
            'phone' => '09-744 1122',
            'approval_status' => 'approved',
            'branches' => [['name' => 'Kuala Terengganu branch', 'address' => 'Kuala Terengganu, Terengganu']],
            'hr_name' => 'Cik Nadia',
            'hr_email' => 'hr@kopidigital.example.my',
        ])->assertRedirect(route('admin.companies.index', ['tab' => 'registered']))->assertSessionHasNoErrors();

        $company = Company::query()->where('company_name', 'Kopi Digital Enterprise')->firstOrFail();
        $this->assertSame(AccountStatus::Invited, $company->user->account_status);
        $this->assertSame(2, $company->branches()->count());
        $this->assertDatabaseHas('COMPANY_BRANCH', ['company_id' => $company->company_id, 'is_hq' => true, 'state' => 'Kelantan']);
        $this->assertDatabaseHas('COMPANY_REQUEST', ['company_request_id' => $source->company_request_id, 'request_status' => 'approved', 'company_id' => $company->company_id]);
    }

    public function test_duplicate_companies_are_rejected(): void
    {
        $this->post(route('admin.companies.store'), [
            'source' => 'direct',
            'name' => 'Nexora Tech Sdn Bhd',
            'ssm_no' => '999',
            'industry' => 'Other',
            'address' => 'KL',
            'email' => 'x@example.my',
            'phone' => '03',
            'approval_status' => 'approved',
            'hr_name' => 'X',
            'hr_email' => 'new-hr@example.my',
        ])->assertSessionHasErrors('name');
    }

    public function test_approving_a_company_request_registers_the_company(): void
    {
        Mail::fake();
        $companyRequest = $this->companyRequest('MelakaSoft Solutions');

        $this->post(route('admin.company-requests.decide', $companyRequest), ['decision' => 'approve'])
            ->assertRedirect(route('admin.companies.index', ['tab' => 'requests']));

        $company = Company::query()->where('company_name', 'MelakaSoft Solutions')->firstOrFail();
        $this->assertSame(RequestStatus::Approved, $companyRequest->fresh()->request_status);
        $this->assertSame($company->company_id, $companyRequest->fresh()->company_id);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $companyRequest->student->user_id, 'notif_type' => 'company_request']);
    }

    public function test_a_request_for_an_existing_company_is_linked_to_it(): void
    {
        $companyRequest = $this->companyRequest('Sinar Robotics Sdn Bhd');

        $this->post(route('admin.company-requests.decide', $companyRequest), ['decision' => 'approve'])->assertSessionHas('status');

        $this->assertSame(1, Company::query()->where('company_name', 'Sinar Robotics Sdn Bhd')->count());
        $this->assertNotNull($companyRequest->fresh()->company_id);
    }

    public function test_company_request_document_can_be_previewed(): void
    {
        Storage::fake('local');
        $companyRequest = $this->companyRequest('Borneo GeoSpatial');
        $companyRequest->update(['supporting_doc_path' => 'students/9/company-requests/k3J9aQpL0mZx7Vb2NcT8yR4wE6uI1oPaSdFgHjKl.pdf']);
        Storage::disk('local')->put($companyRequest->supporting_doc_path, '%PDF-1.4 offer');

        $this->get(route('admin.company-requests.show', $companyRequest))
            ->assertOk()
            ->assertSee('Supporting_Document_BorneoGeoSpatial.pdf')
            ->assertSee(route('admin.company-requests.document', $companyRequest));

        $this->get(route('admin.company-requests.document', $companyRequest))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=Supporting_Document_BorneoGeoSpatial.pdf');
    }

    public function test_missing_company_request_document_shows_not_available(): void
    {
        Storage::fake('local');
        $companyRequest = $this->companyRequest('Borneo GeoSpatial');

        $this->get(route('admin.company-requests.show', $companyRequest))
            ->assertOk()
            ->assertSee('Not available');

        $this->get(route('admin.company-requests.document', $companyRequest))
            ->assertRedirect(route('admin.company-requests.show', $companyRequest))
            ->assertSessionHas('error');
    }

    public function test_rejecting_a_company_request_requires_remarks(): void
    {
        $companyRequest = $this->companyRequest('Borneo GeoSpatial');

        $this->post(route('admin.company-requests.decide', $companyRequest), ['decision' => 'reject'])->assertSessionHasErrors('remarks');
        $this->post(route('admin.company-requests.decide', $companyRequest), ['decision' => 'reject', 'remarks' => 'Not a valid company.'])->assertSessionHas('status');

        $this->assertSame(RequestStatus::Rejected, $companyRequest->fresh()->request_status);
    }

    public function test_faculty_admin_cannot_assign_students_of_another_faculty(): void
    {
        $placement = $this->placementOf('Chong Mei Yee');
        $lecturer = FacultySupervisor::query()->where('full_name', 'Pn. Rosmiza')->firstOrFail();

        $this->get(route('admin.assignments.index'))->assertOk()->assertDontSee('Chong Mei Yee');

        $this->post(route('admin.assignments.store'), ['students' => [$placement->placement_id], 'lecturer' => $lecturer->lecturer_id])
            ->assertSessionHasErrors('students');

        $this->assertNull($placement->fresh()->lecturer_id);
    }

    public function test_faculty_admin_cannot_decide_placements_of_another_faculty(): void
    {
        $this->post(route('admin.placements.reject', $this->placementOf('Aiman Zaki')))->assertNotFound();
        $this->get(route('admin.placements.index'))->assertOk()->assertDontSee('Aiman Zaki');
    }

    public function test_placement_needs_a_faculty_supervisor_before_approval(): void
    {
        $this->manageEveryFaculty();
        $placement = $this->placementOf('Chong Mei Yee');

        $this->post(route('admin.placements.approve', $placement))->assertSessionHasErrors('placement');
        $this->assertSame(PlacementStatus::Pending, $placement->fresh()->placement_status);
    }

    public function test_approve_selected_approves_only_ready_placements(): void
    {
        $this->post(route('admin.placements.approve-many'))->assertSessionHas('status', '1 placement approved.');

        $this->assertSame(PlacementStatus::Active, $this->placementOf('Ahmad Farhan')->placement_status);
        $this->assertSame(PlacementStatus::Pending, $this->placementOf('Chong Mei Yee')->placement_status);
    }

    public function test_placement_can_be_rejected(): void
    {
        $this->manageEveryFaculty();
        $placement = $this->placementOf('Aiman Zaki');

        $this->post(route('admin.placements.reject', $placement))->assertSessionHas('status', 'Placement rejected.');

        $this->assertSame(PlacementStatus::Rejected, $placement->fresh()->placement_status);
    }

    public function test_approving_a_placement_change_forwards_it_to_the_new_company(): void
    {
        $changeRequest = PlacementChangeRequest::query()
            ->whereHas('approvals', fn ($query) => $query->where('approver_role', 'admin')->where('decision', 'pending'))
            ->firstOrFail();

        $this->post(route('admin.placement-changes.decide', $changeRequest), ['decision' => 'approve', 'remarks' => 'OK'])
            ->assertRedirect(route('admin.placement-changes.index'));

        $this->assertDatabaseHas('CHANGE_APPROVAL', ['request_id' => $changeRequest->request_id, 'approver_role' => 'admin', 'decision' => 'approved']);
        $this->assertDatabaseHas('CHANGE_APPROVAL', ['request_id' => $changeRequest->request_id, 'approver_role' => 'company', 'decision' => 'pending', 'user_id' => $changeRequest->newCompany->user_id]);
    }

    public function test_rejecting_a_placement_change_closes_it(): void
    {
        $changeRequest = PlacementChangeRequest::query()
            ->whereHas('approvals', fn ($query) => $query->where('approver_role', 'admin')->where('decision', 'pending'))
            ->firstOrFail();

        $this->post(route('admin.placement-changes.decide', $changeRequest), ['decision' => 'reject', 'remarks' => 'Too late in the session.'])
            ->assertSessionHas('status', 'Change request rejected.');

        $this->assertSame(RequestStatus::Rejected, $changeRequest->fresh()->request_status);
        $this->assertSame(0, ChangeApproval::query()->where('request_id', $changeRequest->request_id)->where('approver_role', 'company')->count());
    }

    public function test_approving_a_claim_requires_an_expected_payment_date(): void
    {
        $claim = $this->pendingClaim();

        $this->post(route('admin.claims.decide', $claim), ['decision' => 'approve'])->assertSessionHasErrors('expected_payment_date');

        $this->post(route('admin.claims.decide', $claim), ['decision' => 'approve', 'expected_payment_date' => today()->addWeek()->toDateString()])
            ->assertSessionHas('status', 'Claim approved. Expected payment date recorded.');

        $claim->refresh();
        $this->assertSame(ClaimStatus::Approved, $claim->claim_status);
        $this->assertNotNull($claim->decided_at);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $claim->visit->lecturer->user_id, 'reference_id' => $claim->claim_id, 'notif_type' => 'claim']);
    }

    public function test_a_claim_above_the_state_capping_cannot_be_approved(): void
    {
        $claim = $this->pendingClaim();
        $cap = ClaimPolicy::capForBranch($claim->visit->placement->branch);
        $claim->update(['claim_amount' => $cap + 50]);

        $this->post(route('admin.claims.decide', $claim), ['decision' => 'approve', 'expected_payment_date' => today()->addWeek()->toDateString()])
            ->assertSessionHasErrors('decision');

        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->claim_status);
    }

    public function test_claim_receipts_have_readable_names_and_open_in_the_browser(): void
    {
        Storage::fake('local');
        $claim = $this->pendingClaim();
        $item = $claim->items()->create([
            'item_type' => 'toll',
            'description' => 'Ayer Keroh ⇄ Juru',
            'amount' => 74.40,
            'receipt_path' => 'claims/'.$claim->claim_id.'/5d3z2l0fvmaqLG9aDtfbMfg2hW8UUN8l4xyz.pdf',
        ]);
        Storage::disk('local')->put($item->receipt_path, '%PDF-1.4 receipt');

        $this->get(route('admin.claims.index', ['claim' => $claim->claim_id]))
            ->assertOk()
            ->assertSee('Toll · Ayer Keroh ⇄ Juru')
            ->assertSee('RM 74.40 · PDF')
            ->assertDontSee('5d3z2l0fvmaqLG9aDtfbMfg2hW8UUN8l4xyz.pdf')
            ->assertSee(route('admin.claims.receipt', [$claim->claim_id, $item->item_id]));

        $this->get(route('admin.claims.receipt', [$claim->claim_id, $item->item_id]))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=toll-receipt-'.$claim->reference().'.pdf');
    }

    public function test_missing_receipt_files_show_a_message(): void
    {
        $claim = $this->pendingClaim();
        $item = $claim->items()->create(['item_type' => 'meals', 'amount' => 10, 'receipt_path' => 'claims/gone.pdf']);

        $this->get(route('admin.claims.receipt', [$claim->claim_id, $item->item_id]))
            ->assertRedirect(route('admin.claims.index', ['claim' => $claim->claim_id]))
            ->assertSessionHas('error');
    }

    public function test_a_receipt_can_only_be_opened_through_its_own_claim(): void
    {
        $claim = $this->pendingClaim();
        $otherItem = ExpenseClaim::query()->whereKeyNot($claim->claim_id)->firstOrFail()->items()->firstOrFail();

        $this->get(route('admin.claims.receipt', [$claim->claim_id, $otherItem->item_id]))->assertNotFound();
    }

    public function test_decided_claims_cannot_be_decided_again(): void
    {
        $paid = ExpenseClaim::query()->where('claim_status', ClaimStatus::Paid)->firstOrFail();

        $this->post(route('admin.claims.decide', $paid), ['decision' => 'reject', 'remarks' => 'x'])->assertNotFound();
    }

    public function test_admin_can_record_a_payment(): void
    {
        $claim = ExpenseClaim::query()->where('claim_status', ClaimStatus::Approved)->firstOrFail();

        $this->post(route('admin.claims.payments.store', $claim), [
            'payment_date' => today()->toDateString(),
            'reference' => 'PV-2026-12-0457',
        ])->assertRedirect(route('admin.claims.payments.index'));

        $claim->refresh();
        $this->assertSame(ClaimStatus::Paid, $claim->claim_status);
        $this->assertSame('PV-2026-12-0457', $claim->payment_reference);
    }

    public function test_payment_needs_a_bursary_reference_and_reopens_the_modal(): void
    {
        $claim = ExpenseClaim::query()->where('claim_status', ClaimStatus::Approved)->firstOrFail();

        $this->post(route('admin.claims.payments.store', $claim), ['payment_date' => today()->toDateString()])
            ->assertRedirect(route('admin.claims.payments.index').'#pay-'.$claim->claim_id)
            ->assertSessionHasErrors('reference');
    }

    public function test_report_summary_can_be_filtered_and_exported(): void
    {
        $this->get(route('admin.reports.index', ['programme' => 'BITC']))
            ->assertOk()
            ->assertSee('BITC – Bachelor of Computer Science (Computer Networking) with Honours')
            ->assertDontSee('BITS – Bachelor of Computer Science (Software Development) with Honours');

        $response = $this->get(route('admin.reports.export'));

        $response->assertOk()->assertDownload('placement-summary.csv');
        $this->assertStringContainsString('BITS – Bachelor of Computer Science (Software Development) with Honours', $response->streamedContent());
    }

    public function test_dashboard_shows_supervisor_and_intern_cards_with_list_buttons(): void
    {
        $this->travelTo('2026-12-01');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Faculty supervisors (SVF)')
            ->assertSee('Students interning · Session 2026/2027')
            ->assertSee(route('admin.supervisors.index'))
            ->assertSee(route('admin.interns.index'));
    }

    public function test_supervisor_list_shows_only_the_admins_faculty(): void
    {
        FacultySupervisor::factory()->create(['full_name' => 'Dr. Mechanical Only', 'faculty' => 'FTKM']);

        $this->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertSee('Dr. Safiza Kamal')
            ->assertDontSee('Dr. Mechanical Only');
    }

    public function test_intern_list_shows_approved_placements_of_the_current_session(): void
    {
        $this->travelTo('2026-12-01');

        $intern = fn (string $name, string $programme, PlacementStatus $status, string $start, string $end) => Placement::factory()->create([
            'student_id' => Student::factory()->create(['full_name' => $name, 'programme' => $programme])->student_id,
            'placement_status' => $status,
            'start_date' => $start,
            'end_date' => $end,
        ]);

        $intern('Session Intern', 'BITS', PlacementStatus::Active, '2026-09-01', '2027-02-14');
        $intern('Finished Intern', 'BITS', PlacementStatus::Completed, '2026-06-01', '2026-11-30');
        $intern('Last Session Intern', 'BITS', PlacementStatus::Completed, '2025-03-01', '2025-08-01');
        $intern('Waiting Intern', 'BITS', PlacementStatus::Pending, '2027-02-01', '2027-07-31');
        $intern('Mechanical Intern', 'BMKV', PlacementStatus::Active, '2026-09-01', '2027-02-14');

        $this->get(route('admin.interns.index'))
            ->assertOk()
            ->assertSee('Session 2026/2027')
            ->assertSee('Session Intern')
            ->assertSee('Finished Intern')
            ->assertDontSee('Last Session Intern')
            ->assertDontSee('Waiting Intern')
            ->assertDontSee('Mechanical Intern');
    }
}
