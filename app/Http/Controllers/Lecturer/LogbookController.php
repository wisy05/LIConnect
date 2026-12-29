<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\LogbookStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Models\LogbookEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LogbookController extends Controller
{
    use ResolvesLecturer;

    /**
     * Tab value => entry status shown in that tab (null = every non-draft).
     *
     * @var array<string, LogbookStatus|null>
     */
    private const TABS = [
        'all' => null,
        'pending' => LogbookStatus::Submitted,
        'verified' => LogbookStatus::Verified,
        'returned' => LogbookStatus::Returned,
    ];

    /**
     * Student logbook (read only): every submitted entry with the company
     * supervisor's decision and comment ({student} is the placement id).
     */
    public function index(Request $request, int $student): View
    {
        $placement = $this->placement($request, $student);

        $all = $placement->logbookEntries()
            ->where('entry_status', '!=', LogbookStatus::Draft)
            ->orderByDesc('entry_date')
            ->get();

        $tab = array_key_exists((string) $request->query('status'), self::TABS) ? (string) $request->query('status') : 'all';
        $entries = $all->when(self::TABS[$tab], fn ($entries, LogbookStatus $status) => $entries->where('entry_status', $status))->values();
        $selected = $all->firstWhere('entry_id', (int) $request->query('entry')) ?? $entries->first();

        return view('lecturer.students.logbook', [
            'student' => [
                'id' => $placement->placement_id,
                'name' => $placement->student->full_name,
                'description' => $placement->student->matric_no.' · '.$this->location($placement),
                'supervisor' => $placement->companySupervisor?->full_name ?? 'Not assigned',
            ],
            'entries' => $entries->map(fn (LogbookEntry $entry): array => [
                'id' => $entry->entry_id,
                'date' => $entry->entry_date->format('d M Y'),
                'week' => 'Week '.$placement->currentWeek($entry->entry_date),
                'task' => $entry->tasks_description,
                'hours' => (float) $entry->working_hours,
                'status' => $entry->entry_status->label(),
                'has_comment' => filled($entry->sv_comment),
            ])->all(),
            'entry' => $selected ? [
                'id' => $selected->entry_id,
                'title' => 'Entry · '.$selected->entry_date->format('d M Y'),
                'subtitle' => 'Week '.$placement->currentWeek($selected->entry_date).' · '.$selected->entry_date->format('l'),
                'status' => $selected->entry_status->label(),
                'hours' => (float) $selected->working_hours,
                'submitted' => $selected->submitted_at?->format('d M Y, g:i A') ?? '—',
                'verified' => $selected->verified_at?->format('d M Y, g:i A'),
                'details' => $selected->tasks_description,
                'skills' => $selected->skills_learned ?? '—',
                'comment' => $selected->sv_comment,
                'attachment' => $selected->attachment_path ? basename($selected->attachment_path) : null,
            ] : null,
            'tabs' => [
                'all' => 'All ('.$all->count().')',
                'pending' => 'Pending ('.$all->where('entry_status', LogbookStatus::Submitted)->count().')',
                'verified' => 'Verified ('.$all->where('entry_status', LogbookStatus::Verified)->count().')',
                'returned' => 'Returned ('.$all->where('entry_status', LogbookStatus::Returned)->count().')',
            ],
        ]);
    }
}
