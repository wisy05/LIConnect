<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacultySupervisor;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FacultySupervisorController extends Controller
{
    /**
     * Faculty supervisors (SVF) of the admin's faculty, with their state and
     * current supervision load (opened from the dashboard card).
     */
    public function index(Request $request): View
    {
        $faculty = $request->user()->managedFaculty();
        $search = mb_strtolower(trim((string) $request->query('q')));

        $lecturers = FacultySupervisor::query()
            ->inFaculty($faculty)
            ->with('user')
            ->withCount('currentPlacements')
            ->orderBy('full_name')
            ->get();

        $rows = $lecturers
            ->when($search !== '', fn ($rows) => $rows->filter(fn (FacultySupervisor $lecturer): bool => str_contains(mb_strtolower($lecturer->full_name.' '.$lecturer->user->email), $search)))
            ->map(fn (FacultySupervisor $lecturer): array => [
                'initials' => $lecturer->user->initials(),
                'name' => $lecturer->full_name,
                'email' => $lecturer->user->email,
                'faculty' => $lecturer->faculty ?? '—',
                'phone' => $lecturer->phone_no ?? '—',
                'state' => $lecturer->assigned_state,
                'choices' => collect($lecturer->preferredStates())->map(fn (string $state, int $index): string => ($index + 1).'. '.$state)->implode(' · ') ?: '—',
                'students' => $lecturer->current_placements_count,
                'status' => $lecturer->user->account_status->label(),
            ])
            ->values()
            ->all();

        return view('admin.supervisors.index', [
            'faculty' => $faculty ? $faculty.' – '.Lookups::facultyName($faculty) : 'All faculties',
            'lecturers' => $rows,
            'total' => $lecturers->count(),
        ]);
    }
}
