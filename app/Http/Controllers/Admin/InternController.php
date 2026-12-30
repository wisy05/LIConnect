<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Support\AcademicSession;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InternController extends Controller
{
    /**
     * Students of the admin's faculty doing their internship in the current
     * session: approved placements (ongoing or completed) whose period falls
     * within the session (opened from the dashboard card).
     */
    public function index(Request $request): View
    {
        $faculty = $request->user()->managedFaculty();
        $session = AcademicSession::current();
        $search = mb_strtolower(trim((string) $request->query('q')));
        $state = $request->query('state');

        $placements = self::inSession(Placement::query()->inFaculty($faculty), $session)
            ->with(['student', 'company', 'branch', 'lecturer'])
            ->orderBy('start_date')
            ->get();

        $rows = $placements
            ->when($search !== '', fn ($rows) => $rows->filter(fn (Placement $placement): bool => str_contains(
                mb_strtolower($placement->student->full_name.' '.$placement->student->matric_no.' '.$placement->company->company_name),
                $search,
            )))
            ->when($state, fn ($rows, string $state) => $rows->filter(fn (Placement $placement): bool => $placement->state() === $state))
            ->map(fn (Placement $placement): array => [
                'name' => $placement->student->full_name,
                'matric_no' => $placement->student->matric_no,
                'programme' => $placement->student->programme,
                'company' => $placement->company->shortName().' · '.($placement->branch?->branch_name ?? '—'),
                'state' => $placement->state() ?? '—',
                'lecturer' => $placement->lecturer?->full_name,
                'period' => $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y'),
                'status' => $placement->placement_status === PlacementStatus::Active ? 'Ongoing' : 'Completed',
            ])
            ->values()
            ->all();

        return view('admin.interns.index', [
            'faculty' => $faculty ? $faculty.' – '.Lookups::facultyName($faculty) : 'All faculties',
            'session' => $session->label(),
            'interns' => $rows,
            'total' => $placements->pluck('student_id')->unique()->count(),
            'states' => $placements->map(fn (Placement $placement): ?string => $placement->state())->filter()->unique()->sort()
                ->mapWithKeys(fn (string $state): array => [$state => $state])->all(),
        ]);
    }

    /**
     * Approved placements (ongoing or completed) that overlap the session.
     *
     * @param  Builder<Placement>  $query
     * @return Builder<Placement>
     */
    public static function inSession(Builder $query, AcademicSession $session): Builder
    {
        return $query
            ->whereIn('placement_status', [PlacementStatus::Active, PlacementStatus::Completed])
            ->where('start_date', '<=', $session->end->toDateString())
            ->where('end_date', '>=', $session->start->toDateString());
    }
}
