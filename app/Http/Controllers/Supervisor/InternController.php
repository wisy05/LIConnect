<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Models\Placement;
use App\Models\StudentDocument;
use App\Support\Lookups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InternController extends Controller
{
    use ResolvesSupervisor;

    /**
     * CSV-03 · My Interns.
     */
    public function index(Request $request): View
    {
        $search = mb_strtolower(trim((string) $request->query('q')));
        $status = PlacementStatus::tryFrom((string) $request->query('status'));

        $interns = $this->interns($request)
            ->with(['student.user', 'lecturer'])
            ->withCount(['logbookEntries' => fn ($query) => $query->where('entry_status', '!=', LogbookStatus::Draft)])
            ->when($status, fn ($query) => $query->where('placement_status', $status))
            ->orderByDesc('start_date')
            ->get()
            ->when($search !== '', fn ($interns) => $interns->filter(fn (Placement $placement): bool => str_contains(mb_strtolower($placement->student->full_name.' '.$placement->student->matric_no), $search)));

        return view('supervisor.interns.index', [
            'interns' => $interns->map(fn (Placement $placement): array => [
                'id' => $placement->placement_id,
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'phone' => $placement->student->phone_no ?? $placement->student->user->email,
                'programme' => $placement->student->programme,
                'faculty' => $placement->student->faculty,
                'period' => $placement->start_date->format('d M y').' – '.$placement->end_date->format('d M y'),
                'faculty_supervisor' => $placement->lecturer?->full_name ?? 'Not assigned',
                'logbook' => $placement->logbook_entries_count.' / 120',
                'status' => $placement->placement_status->label(),
            ])->values()->all(),
            'statuses' => PlacementStatus::options(),
        ]);
    }

    /**
     * CSV-04 · Intern Details.
     */
    public function show(Request $request, int $intern): View
    {
        $placement = $this->intern($request, $intern);
        $student = $placement->student;
        $lecturer = $placement->lecturer;
        $logbook = $placement->logbookEntries()->get();
        $documents = collect([$placement->application?->resume, $placement->application?->letter])
            ->merge($student->documents()->where('document_type', 'transcript')->get())
            ->filter()
            ->unique('document_id');

        return view('supervisor.interns.show', [
            'intern' => [
                'id' => $placement->placement_id,
                'name' => $student->full_name,
                'full_name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'email' => $student->user->email,
                'phone' => $student->phone_no ?? '—',
                'programme_name' => $student->programme.' – '.Lookups::programmeName($student->programme),
                'faculty_name' => $student->faculty.', UTeM',
                'position' => $this->positionTitle($placement).' · '.$placement->company->company_name.', '.($placement->branch?->branch_name ?? '—'),
                'start_date' => $placement->start_date->format('d M Y'),
                'end_date' => $placement->end_date->format('d M Y'),
                'week' => $placement->currentWeek(),
                'weeks' => $placement->totalWeeks(),
                'documents' => $documents->map(fn (StudentDocument $document): array => [
                    'name' => $document->file_name,
                    'meta' => ucfirst($document->document_type).' · '.$document->uploaded_at->format('d M Y'),
                ])->values()->all(),
                'lecturer' => [
                    'initials' => $lecturer?->user->initials() ?? '—',
                    'name' => $lecturer?->full_name ?? 'Not assigned yet',
                    'role' => 'Faculty Supervisor · '.($lecturer?->faculty ?? 'FTMK'),
                    'email' => $lecturer?->user->email ?? '—',
                    'phone' => $lecturer?->phone_no ?? '—',
                ],
                'logbook_summary' => [
                    'Verified' => $logbook->where('entry_status', LogbookStatus::Verified)->count(),
                    'Pending' => $logbook->where('entry_status', LogbookStatus::Submitted)->count(),
                    'Returned' => $logbook->where('entry_status', LogbookStatus::Returned)->count(),
                ],
                'evaluation_opens' => EvaluationController::opensOn($placement)->format('d M Y'),
            ],
        ]);
    }
}
