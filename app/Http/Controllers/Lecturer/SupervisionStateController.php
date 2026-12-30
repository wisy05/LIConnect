<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Lecturer\UpdateSupervisionStatesRequest;
use App\Models\Placement;
use App\Support\Lookups;
use App\Support\SupervisorAllocation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupervisionStateController extends Controller
{
    use ResolvesLecturer;

    /**
     * Supervision State: the lecturer ranks up to three states; the LI admin's
     * allocation tries every 1st choice, then 2nd, then 3rd.
     */
    public function edit(Request $request): View
    {
        $lecturer = $this->lecturer($request);
        $allocation = SupervisorAllocation::forFaculty($lecturer->faculty);
        $needed = $allocation->neededPerState();
        $currentStates = $lecturer->currentPlacements()->with('branch')->get()
            ->map(fn (Placement $placement): ?string => $placement->state())
            ->filter()
            ->countBy();

        return view('lecturer.supervision-state.edit', [
            'choices' => [
                'choice_1' => $lecturer->preferred_state,
                'choice_2' => $lecturer->preferred_state_2,
                'choice_3' => $lecturer->preferred_state_3,
            ],
            'assigned' => $lecturer->assigned_state,
            'currentStates' => $currentStates->all(),
            'states' => Lookups::states(),
            'demand' => collect($allocation->studentsByState())
                ->map(fn (int $students, string $state): array => [
                    'state' => $state,
                    'students' => $students,
                    'needed' => $needed[$state] ?? 0,
                ])
                ->sortByDesc('students')
                ->values()
                ->all(),
            'faculty' => $lecturer->faculty ?? 'your faculty',
        ]);
    }

    public function update(UpdateSupervisionStatesRequest $request): RedirectResponse
    {
        $this->lecturer($request)->update([
            'preferred_state' => $request->validated('choice_1'),
            'preferred_state_2' => $request->validated('choice_2'),
            'preferred_state_3' => $request->validated('choice_3'),
        ]);

        return redirect()->route('lecturer.supervision-state.edit')->with('status', 'Supervision state preferences saved.');
    }
}
