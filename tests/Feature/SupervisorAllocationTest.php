<?php

namespace Tests\Feature;

use App\Enums\PlacementStatus;
use App\Models\Administrator;
use App\Models\CompanyBranch;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Models\Student;
use App\Support\SupervisorAllocation;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * Faculty supervisor (SVF) allocation: one state per SVF, an equal quota per
 * SVF, and an LI admin who only manages their own faculty.
 */
class SupervisorAllocationTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(Administrator::factory()->create(['faculty' => 'FTMK'])->user);
    }

    /**
     * A current placement of an FTMK student (BITS) at a branch in $state.
     */
    private function placementIn(string $state, ?FacultySupervisor $lecturer = null, string $programme = 'BITS'): Placement
    {
        $branch = CompanyBranch::factory()->create(['state' => $state]);

        return Placement::factory()->create([
            'student_id' => Student::factory()->create(['programme' => $programme])->student_id,
            'company_id' => $branch->company_id,
            'branch_id' => $branch->branch_id,
            'lecturer_id' => $lecturer?->lecturer_id,
            'placement_status' => PlacementStatus::Active,
        ]);
    }

    /**
     * @return list<Placement>
     */
    private function placementsIn(string $state, int $count): array
    {
        return array_map(fn (): Placement => $this->placementIn($state), range(1, $count));
    }

    public function test_quota_shares_students_equally_and_covers_every_state(): void
    {
        FacultySupervisor::factory()->count(3)->create();
        $this->placementsIn('Kuala Lumpur', 5);
        $this->placementsIn('Johor', 3);
        $this->placementsIn('Penang', 2);

        $allocation = SupervisorAllocation::forFaculty('FTMK');

        // ⌈10 ÷ 3⌉ = 4 would need 2 + 1 + 1 = 4 SVFs, so the quota rises to 5.
        $this->assertSame(5, $allocation->quota());
        $this->assertSame(['Kuala Lumpur' => 1, 'Johor' => 1, 'Penang' => 1], $allocation->neededPerState());
    }

    public function test_auto_allocate_gives_every_supervisor_one_state_and_honours_preferences(): void
    {
        $johor = FacultySupervisor::factory()->create(['full_name' => 'Dr. A', 'preferred_state' => 'Johor']);
        $kl = FacultySupervisor::factory()->create(['full_name' => 'Dr. B', 'preferred_state' => 'Kuala Lumpur']);
        $other = FacultySupervisor::factory()->create(['full_name' => 'Dr. C']);
        $this->placementsIn('Kuala Lumpur', 4);
        $this->placementsIn('Johor', 2);

        $this->post(route('admin.assignments.auto'))->assertRedirect()->assertSessionHas('status');

        $this->assertSame(0, Placement::query()->whereNull('lecturer_id')->count());
        $this->assertSame(['Johor'], $johor->currentPlacements()->with('branch')->get()->map->state()->unique()->values()->all());
        $this->assertSame(['Kuala Lumpur'], $kl->currentPlacements()->with('branch')->get()->map->state()->unique()->values()->all());
        $this->assertSame('Kuala Lumpur', $other->fresh()->assigned_state);
        $this->assertSame(2, $kl->currentPlacements()->count());
        $this->assertSame(2, $other->currentPlacements()->count());
    }

    public function test_a_spare_supervisor_joins_the_busiest_state_instead_of_staying_idle(): void
    {
        $lecturers = FacultySupervisor::factory()->count(4)->create();
        $this->placementsIn('Kuala Lumpur', 4);
        $this->placementsIn('Johor', 4);
        $this->placementsIn('Penang', 1);

        // ⌈9 ÷ 4⌉ = 3 needs 2 + 2 + 1 = 5 SVFs, so the quota rises to 4: only
        // 1 + 1 + 1 = 3 SVFs are needed and the 4th is spare.
        $this->assertSame(4, SupervisorAllocation::forFaculty('FTMK')->quota());

        $this->post(route('admin.assignments.auto'))->assertSessionHas('status');

        $loads = $lecturers->map(fn (FacultySupervisor $lecturer): int => $lecturer->currentPlacements()->count())->sort()->values()->all();
        $this->assertSame([1, 2, 2, 4], $loads);
        $this->assertSame(0, Placement::query()->whereNull('lecturer_id')->count());
    }

    public function test_students_from_two_states_cannot_be_assigned_together(): void
    {
        $lecturer = FacultySupervisor::factory()->create();

        $this->post(route('admin.assignments.store'), [
            'students' => [$this->placementIn('Kuala Lumpur')->placement_id, $this->placementIn('Johor')->placement_id],
            'lecturer' => $lecturer->lecturer_id,
        ])->assertSessionHasErrors('students');

        $this->assertSame(0, $lecturer->currentPlacements()->count());
    }

    public function test_a_supervisor_only_gets_students_of_their_state(): void
    {
        $lecturer = FacultySupervisor::factory()->create(['assigned_state' => 'Johor']);

        $this->post(route('admin.assignments.store'), [
            'students' => [$this->placementIn('Kuala Lumpur')->placement_id],
            'lecturer' => $lecturer->lecturer_id,
        ])->assertSessionHasErrors('lecturer');

        $placement = $this->placementIn('Johor');

        $this->post(route('admin.assignments.store'), ['students' => [$placement->placement_id], 'lecturer' => $lecturer->lecturer_id])
            ->assertSessionHasNoErrors();

        $this->assertSame($lecturer->lecturer_id, $placement->fresh()->lecturer_id);
    }

    public function test_assignment_respects_the_quota(): void
    {
        [$first] = FacultySupervisor::factory()->count(2)->create();
        $placements = $this->placementsIn('Kuala Lumpur', 4);

        // 4 students ÷ 2 supervisors = quota 2.
        $this->post(route('admin.assignments.store'), [
            'students' => array_map(fn (Placement $placement): int => $placement->placement_id, array_slice($placements, 0, 3)),
            'lecturer' => $first->lecturer_id,
        ])->assertSessionHasErrors('lecturer');

        $this->assertSame(0, $first->currentPlacements()->count());
    }

    public function test_assigning_sets_the_supervision_state(): void
    {
        $lecturer = FacultySupervisor::factory()->create();
        $placement = $this->placementIn('Penang');

        $this->post(route('admin.assignments.store'), ['students' => [$placement->placement_id], 'lecturer' => $lecturer->lecturer_id])
            ->assertSessionHasNoErrors();

        $this->assertSame('Penang', $lecturer->fresh()->assigned_state);
        $this->assertDatabaseHas('NOTIFICATION', ['user_id' => $lecturer->user_id]);
    }

    public function test_admin_sets_a_supervisor_state_only_within_their_faculty(): void
    {
        $lecturer = FacultySupervisor::factory()->create();
        $outsider = FacultySupervisor::factory()->create(['faculty' => 'FTKM']);

        $this->from(route('admin.assignments.index'))
            ->put(route('admin.assignments.zone', $lecturer), ['state' => 'Sabah'])
            ->assertRedirect(route('admin.assignments.index').'#svf-'.$lecturer->lecturer_id)
            ->assertSessionHas('status')
            ->assertSessionHas('zoneLecturer', $lecturer->lecturer_id);
        $this->assertSame('Sabah', $lecturer->fresh()->assigned_state);

        $this->get(route('admin.assignments.index'))->assertSee('Saved');

        $this->put(route('admin.assignments.zone', $outsider), ['state' => 'Sabah'])->assertNotFound();
        $this->assertNull($outsider->fresh()->assigned_state);
    }

    public function test_students_and_supervisors_of_other_faculties_are_hidden(): void
    {
        FacultySupervisor::factory()->create(['full_name' => 'Dr. Mechanical', 'faculty' => 'FTKM']);
        $mechanical = $this->placementIn('Johor', programme: 'BMKV');
        $mechanical->student->update(['full_name' => 'Mechanical Student']);

        $this->get(route('admin.assignments.index'))
            ->assertOk()
            ->assertDontSee('Dr. Mechanical')
            ->assertDontSee('Mechanical Student');
    }

    public function test_lecturer_can_choose_a_preferred_state(): void
    {
        $lecturer = FacultySupervisor::factory()->create();
        $this->actingAs($lecturer->user);

        $this->put(route('lecturer.profile.update'), ['name' => $lecturer->full_name, 'phone' => '06-270 1111', 'preferred_state' => 'Kuala Lumpur'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Kuala Lumpur', $lecturer->fresh()->preferred_state);

        $this->put(route('lecturer.profile.update'), ['name' => $lecturer->full_name, 'phone' => '06-270 1111', 'preferred_state' => 'Atlantis'])
            ->assertSessionHasErrors('preferred_state');
    }
}
