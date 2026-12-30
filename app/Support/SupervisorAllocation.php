<?php

namespace App\Support;

use App\Enums\PlacementStatus;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Collection;

/**
 * Faculty supervisor (SVF) allocation for one faculty.
 *
 * Rules (JK LI briefing):
 * - every SVF supervises students placed in ONE state (their zone);
 * - students are shared equally: quota = ⌈current students ÷ SVF⌉, raised
 *   until every state can be covered by whole SVFs;
 * - an SVF's chosen states (1st, 2nd, then 3rd choice) are honoured while that state still needs
 *   SVFs; otherwise the SVF is given a state that is short of SVFs;
 * - spare SVFs (every state covered) join the state with the most students
 *   per SVF, so nobody is left idle and loads stay even.
 */
class SupervisorAllocation
{
    /**
     * @param  Collection<int, Placement>  $placements  current (pending / ongoing) placements of the faculty
     * @param  Collection<int, FacultySupervisor>  $lecturers  the faculty's SVFs, with currentPlacements.branch loaded
     */
    public function __construct(
        public readonly Collection $placements,
        public readonly Collection $lecturers,
    ) {}

    public static function forFaculty(?string $faculty): self
    {
        return new self(
            Placement::query()
                ->inFaculty($faculty)
                ->whereIn('placement_status', [PlacementStatus::Pending, PlacementStatus::Active])
                ->with(['student.user', 'company', 'branch', 'lecturer'])
                ->orderBy('placement_id')
                ->get(),
            FacultySupervisor::query()
                ->inFaculty($faculty)
                ->with(['user', 'currentPlacements.branch'])
                ->orderBy('full_name')
                ->get(),
        );
    }

    /**
     * Current students per state (students whose branch has no state are left out).
     *
     * @return array<string, int>
     */
    public function studentsByState(): array
    {
        $counts = $this->placements
            ->filter(fn (Placement $placement): bool => $placement->state() !== null)
            ->countBy(fn (Placement $placement): string => $placement->state())
            ->all();
        arsort($counts);

        return $counts;
    }

    /**
     * Placements that cannot be grouped because the branch has no state.
     *
     * @return Collection<int, Placement>
     */
    public function withoutState(): Collection
    {
        return $this->placements->filter(fn (Placement $placement): bool => $placement->state() === null)->values();
    }

    /**
     * Maximum students per SVF: ⌈students ÷ SVF⌉, raised until the SVFs needed
     * by every state (⌈students in state ÷ quota⌉) fit the number of SVFs.
     */
    public function quota(): int
    {
        $byState = $this->studentsByState();
        $students = array_sum($byState);
        $lecturers = $this->lecturers->count();

        if ($lecturers === 0 || $students === 0) {
            return max(1, $students);
        }

        $quota = (int) ceil($students / $lecturers);
        $largestState = max($byState);

        // With more states than SVFs no quota is enough; stop at the largest
        // state (one SVF per state), the rest stays unassigned.
        while ($quota < $largestState && $this->lecturersNeeded($byState, $quota) > $lecturers) {
            $quota++;
        }

        return $quota;
    }

    /**
     * SVFs each state needs at the current quota.
     *
     * @return array<string, int>
     */
    public function neededPerState(): array
    {
        $quota = $this->quota();

        return array_map(fn (int $students): int => (int) ceil($students / $quota), $this->studentsByState());
    }

    /**
     * Current (pending / ongoing) students of the SVF, in any faculty.
     */
    public function loadOf(FacultySupervisor $lecturer): int
    {
        return $lecturer->currentPlacements->count();
    }

    /**
     * The SVF's state: where their current students are placed (the most
     * common one if older data mixes states), else the state the admin set.
     */
    public function zoneOf(FacultySupervisor $lecturer): ?string
    {
        $states = $lecturer->currentPlacements
            ->map(fn (Placement $placement): ?string => $placement->state())
            ->filter()
            ->countBy()
            ->sortDesc();

        return $states->keys()->first() ?? $lecturer->assigned_state;
    }

    /**
     * Whether the SVF still supervises students in more than one state
     * (older data, before the one-state rule).
     */
    public function hasMixedStates(FacultySupervisor $lecturer): bool
    {
        return $lecturer->currentPlacements->map(fn (Placement $placement): ?string => $placement->state())->filter()->unique()->count() > 1;
    }

    /**
     * Proposed allocation: a state for every SVF without one, then every
     * unassigned student to the least-loaded SVF of their state.
     *
     * @return array{zones: array<int, string>, assignments: array<int, int>, unassigned: list<int>}
     */
    public function plan(): array
    {
        $quota = $this->quota();
        $needed = $this->neededPerState();
        $zones = [];
        $have = array_fill_keys(array_keys($needed), 0);
        $free = [];

        foreach ($this->lecturers as $lecturer) {
            $zone = $this->zoneOf($lecturer);

            if ($zone === null) {
                $free[] = $lecturer;

                continue;
            }

            $zones[$lecturer->lecturer_id] = $zone;
            $have[$zone] = ($have[$zone] ?? 0) + 1;
        }

        // 1. Chosen states, while that state still needs SVFs: every SVF's
        //    first choice is tried before anyone's second, then third choice.
        foreach ([0, 1, 2] as $rank) {
            foreach ($free as $index => $lecturer) {
                $preferred = $lecturer->preferredStates()[$rank] ?? null;

                if ($preferred !== null && ($needed[$preferred] ?? 0) > ($have[$preferred] ?? 0)) {
                    $zones[$lecturer->lecturer_id] = $preferred;
                    $have[$preferred]++;
                    unset($free[$index]);
                }
            }
        }

        // 2. Everyone else goes to the state most short of SVFs.
        foreach ($free as $index => $lecturer) {
            $shortage = collect($needed)->map(fn (int $count, string $state): int => $count - ($have[$state] ?? 0))->filter(fn (int $gap): bool => $gap > 0)->sortDesc();

            if ($shortage->isEmpty()) {
                break;
            }

            $state = $shortage->keys()->first();
            $zones[$lecturer->lecturer_id] = $state;
            $have[$state]++;
            unset($free[$index]);
        }

        // 3. Spare SVFs (every state already covered) go to the state with the
        //    most students per SVF, so the work is shared as evenly as possible.
        $students = $this->studentsByState();

        foreach ($free as $lecturer) {
            if ($students === []) {
                break;
            }

            $state = collect($students)
                ->map(fn (int $count, string $state): float => $count / max(1, $have[$state] ?? 0))
                ->sortDesc()
                ->keys()
                ->first();

            $zones[$lecturer->lecturer_id] = $state;
            $have[$state] = ($have[$state] ?? 0) + 1;
        }

        // 4. Students to the least-loaded SVF of their state, up to the quota.
        $load = $this->lecturers->mapWithKeys(fn (FacultySupervisor $lecturer): array => [$lecturer->lecturer_id => $this->loadOf($lecturer)])->all();
        $assignments = [];
        $unassigned = [];

        foreach ($this->placements->whereNull('lecturer_id') as $placement) {
            $state = $placement->state();
            $candidates = collect($zones)
                ->filter(fn (string $zone, int $lecturerId): bool => $zone === $state && $load[$lecturerId] < $quota)
                ->keys()
                ->sortBy(fn (int $lecturerId): int => $load[$lecturerId]);

            if ($state === null || $candidates->isEmpty()) {
                $unassigned[] = $placement->placement_id;

                continue;
            }

            $lecturerId = $candidates->first();
            $assignments[$placement->placement_id] = $lecturerId;
            $load[$lecturerId]++;
        }

        $newZones = array_filter(
            $zones,
            fn (string $zone, int $lecturerId): bool => $this->lecturers->firstWhere('lecturer_id', $lecturerId)?->assigned_state !== $zone,
            ARRAY_FILTER_USE_BOTH,
        );

        return ['zones' => $newZones, 'assignments' => $assignments, 'unassigned' => $unassigned];
    }

    /**
     * @param  array<string, int>  $byState
     */
    private function lecturersNeeded(array $byState, int $quota): int
    {
        return (int) array_sum(array_map(fn (int $students): int => (int) ceil($students / $quota), $byState));
    }
}
