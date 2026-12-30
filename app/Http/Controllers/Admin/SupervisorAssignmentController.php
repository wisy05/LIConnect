<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignSupervisorRequest;
use App\Models\FacultySupervisor;
use App\Models\Placement;
use App\Models\UserNotification;
use App\Support\Lookups;
use App\Support\SupervisorAllocation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupervisorAssignmentController extends Controller
{
    /**
     * ADM-05 · Faculty Supervisor Assignment ({students} are placement ids).
     *
     * The admin sees the current students of their faculty by state, the
     * quota per SVF, and each SVF's state. "Auto-allocate" applies
     * SupervisorAllocation::plan().
     */
    public function index(Request $request): View
    {
        $faculty = $request->user()->managedFaculty();
        $allocation = SupervisorAllocation::forFaculty($faculty);
        $quota = $allocation->quota();
        $plan = $allocation->plan();
        $placements = $allocation->placements->sortBy([['lecturer_id', 'asc'], ['placement_id', 'asc']]);

        $search = mb_strtolower(trim((string) $request->query('q')));
        $state = $request->query('state');
        $filtered = $placements
            ->when($search !== '', fn (Collection $rows) => $rows->filter(fn (Placement $placement): bool => str_contains(mb_strtolower($placement->student->full_name.' '.$placement->student->matric_no), $search)))
            ->when($state, fn (Collection $rows, string $state) => $rows->filter(fn (Placement $placement): bool => $placement->state() === $state))
            ->when($request->query('assignment') === 'unassigned', fn (Collection $rows) => $rows->whereNull('lecturer_id'))
            ->when($request->query('assignment') === 'assigned', fn (Collection $rows) => $rows->whereNotNull('lecturer_id'));

        $lecturers = $allocation->lecturers->map(fn (FacultySupervisor $lecturer): array => [
            'id' => $lecturer->lecturer_id,
            'name' => $lecturer->full_name,
            'preferred' => $lecturer->preferredStates(),
            'choices' => collect($lecturer->preferredStates())->map(fn (string $state, int $index): string => ($index + 1).'. '.$state)->implode(' · ') ?: '—',
            'zone' => $allocation->zoneOf($lecturer),
            'mixed' => $allocation->hasMixedStates($lecturer),
            'students' => $allocation->loadOf($lecturer),
            'can_change_zone' => $allocation->loadOf($lecturer) === 0,
        ]);

        $byState = $allocation->studentsByState();
        $needed = $allocation->neededPerState();
        $unassigned = $placements->whereNull('lecturer_id');
        $selectable = $lecturers->when($state, fn ($rows, string $state) => $rows->filter(fn (array $lecturer): bool => in_array($lecturer['zone'], [null, $state], true)));

        return view('admin.assignments.index', [
            'faculty' => $faculty ? $faculty.' – '.Lookups::facultyName($faculty) : 'All faculties',
            'students' => $filtered->map(fn (Placement $placement): array => [
                'id' => $placement->placement_id,
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'programme' => $placement->student->programme,
                'company' => $placement->company->shortName().' · '.($placement->branch?->branch_name ?? '—'),
                'state' => $placement->state(),
                'lecturer' => $placement->lecturer?->full_name,
            ])->values()->all(),
            'lecturers' => $lecturers->all(),
            'selectableLecturers' => $selectable->mapWithKeys(fn (array $lecturer): array => [
                $lecturer['id'] => $lecturer['name'].' · '.($lecturer['zone'] ?? 'no state yet').' ('.$lecturer['students'].'/'.$quota.')',
            ])->all(),
            'quota' => $quota,
            'formula' => [
                'students' => array_sum($byState),
                'lecturers' => $allocation->lecturers->count(),
            ],
            'stateRows' => collect($byState)->map(fn (int $students, string $stateName): array => [
                'state' => $stateName,
                'students' => $students,
                'assigned' => $placements->filter(fn (Placement $placement): bool => $placement->state() === $stateName && $placement->lecturer_id !== null)->count(),
                'needed' => $needed[$stateName],
                'lecturers' => $lecturers->where('zone', $stateName)->count(),
                'preferring' => $lecturers->filter(fn (array $lecturer): bool => in_array($stateName, $lecturer['preferred'], true))->count(),
            ])->values()->all(),
            'withoutState' => $allocation->withoutState()->count(),
            'unassignedCount' => $unassigned->count(),
            'plan' => [
                'students' => count($plan['assignments']),
                'zones' => count($plan['zones']),
                'left' => count($plan['unassigned']),
            ],
            'selected' => $state ? $unassigned->filter(fn (Placement $placement): bool => $placement->state() === $state)->pluck('placement_id')->values()->all() : [],
            'states' => collect($byState)->keys()->mapWithKeys(fn (string $name): array => [$name => $name.' ('.$byState[$name].')'])->all(),
            'stateOptions' => Lookups::states(),
            'assignmentStatuses' => ['unassigned' => 'Unassigned', 'assigned' => 'Assigned'],
        ]);
    }

    public function store(AssignSupervisorRequest $request): RedirectResponse
    {
        $lecturer = FacultySupervisor::query()->findOrFail($request->validated('lecturer'));
        $placements = Placement::query()->whereIn('placement_id', $request->validated('students'))->whereNull('lecturer_id')->with(['student', 'company', 'branch'])->get();

        DB::transaction(fn () => $this->assign($lecturer, $placements));

        return redirect()->route('admin.assignments.index')->with('status', trans_choice(
            ':count student assigned to :name.|:count students assigned to :name.',
            $placements->count(),
            ['name' => $lecturer->full_name],
        ));
    }

    /**
     * "Auto-allocate": gives every SVF without a state a state (1st, 2nd, then 3rd choice
     * first, then where SVFs are short) and shares the unassigned students
     * of each state equally among that state's SVFs, up to the quota.
     */
    public function auto(Request $request): RedirectResponse
    {
        $allocation = SupervisorAllocation::forFaculty($request->user()->managedFaculty());
        $plan = $allocation->plan();

        DB::transaction(function () use ($allocation, $plan): void {
            foreach ($plan['zones'] as $lecturerId => $state) {
                $allocation->lecturers->firstWhere('lecturer_id', $lecturerId)->update(['assigned_state' => $state]);
            }

            collect($plan['assignments'])
                ->groupBy(fn (int $lecturerId): int => $lecturerId, preserveKeys: true)
                ->each(fn ($assignments, int $lecturerId) => $this->assign(
                    $allocation->lecturers->firstWhere('lecturer_id', $lecturerId),
                    $allocation->placements->whereIn('placement_id', $assignments->keys()->all()),
                ));
        });

        $message = trans_choice(':count student assigned automatically.|:count students assigned automatically.', count($plan['assignments']));

        if ($plan['unassigned'] !== []) {
            $message .= ' '.trans_choice(':count student still needs a supervisor – add more lecturers or assign manually.|:count students still need a supervisor – add more lecturers or assign manually.', count($plan['unassigned']));
        }

        return redirect()->route('admin.assignments.index')->with('status', $message);
    }

    /**
     * Set the state (zone) of an SVF who has no current students yet.
     */
    public function zone(Request $request, FacultySupervisor $lecturer): RedirectResponse
    {
        abort_unless($request->user()->managesFaculty($lecturer->faculty), 404);

        $validated = $request->validate(['state' => ['nullable', Rule::in(array_keys(Lookups::states()))]]);
        $current = $lecturer->currentPlacements()->with('branch')->get()->map(fn (Placement $placement): ?string => $placement->state())->filter()->unique();

        // Back to the lecturer's row (the form sits low on the page), with the result shown beside it.
        $back = redirect()->to(strtok(url()->previous(), '#').'#svf-'.$lecturer->lecturer_id)->with('zoneLecturer', $lecturer->lecturer_id);

        if ($current->isNotEmpty() && ! $current->contains($validated['state'])) {
            return $back->with('zoneError', "Already supervises students in {$current->implode(', ')}. The state can only change when those placements end.");
        }

        $lecturer->update(['assigned_state' => $validated['state']]);

        return $back->with('status', $validated['state']
            ? "{$lecturer->full_name} will supervise students in {$validated['state']}."
            : "{$lecturer->full_name} has no supervision state now.");
    }

    /**
     * @param  Collection<int, Placement>|\Illuminate\Support\Collection<int, Placement>  $placements
     */
    private function assign(FacultySupervisor $lecturer, $placements): void
    {
        if ($placements->isEmpty()) {
            return;
        }

        $state = $placements->first()->state();

        if ($lecturer->assigned_state !== $state) {
            $lecturer->update(['assigned_state' => $state]);
        }

        foreach ($placements as $placement) {
            $placement->update(['lecturer_id' => $lecturer->lecturer_id]);

            UserNotification::send($placement->student->user_id, 'Faculty supervisor assigned', $lecturer->full_name.' is your faculty supervisor for industrial training.', 'placement', $placement->placement_id, [
                'Faculty supervisor' => $lecturer->full_name,
                'Faculty' => $lecturer->faculty ? $lecturer->faculty.' – '.Lookups::facultyName($lecturer->faculty) : null,
                'Email' => $lecturer->user->email,
                'Phone' => $lecturer->phone_no,
                'Office' => $lecturer->office,
            ], route('student.dashboard'));
        }

        UserNotification::send(
            $lecturer->user_id,
            trans_choice('New student assigned|:count new students assigned', $placements->count()),
            'The LI administrator assigned '.trans_choice('a new student|:count new students', $placements->count()).' in '.$state.' to you as faculty supervisor.',
            'placement',
            null,
            ['Supervision state' => $state] + $placements->values()->mapWithKeys(fn (Placement $placement, int $index): array => [
                'Student '.($index + 1) => $placement->student->full_name.' ('.$placement->student->matric_no.', '.$placement->student->programme.') – '.$placement->company->company_name.', '.($placement->branch?->branch_name ?? '—'),
            ])->all(),
            route('lecturer.students.index'),
        );
    }
}
