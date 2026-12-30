<?php

namespace App\Http\Controllers\Student;

use App\Enums\LogbookStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreLogbookEntryRequest;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\UserNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LogbookController extends Controller
{
    use ResolvesStudent;

    /**
     * STU-09 · Daily Logbook.
     */
    public function index(Request $request): View
    {
        $placement = $this->placement($request);
        $all = $placement?->logbookEntries()->orderByDesc('entry_date')->get() ?? collect();
        $entries = $this->filter($request, $all, $placement);

        $submitted = $all->where('entry_status', '!=', LogbookStatus::Draft);
        $weeks = $all->map(fn (LogbookEntry $entry): int => $placement->currentWeek($entry->entry_date))->unique()->sortDesc()
            ->mapWithKeys(fn (int $number): array => [$number => 'Week '.$number.' ('.$placement->start_date->copy()->addWeeks($number - 1)->format('d M').')'])
            ->all();

        return view('student.logbook.index', [
            'entries' => $entries->map(fn (LogbookEntry $entry): array => [
                'id' => $entry->entry_id,
                'date' => $entry->entry_date->format('d M Y'),
                'lessons' => $entry->skills_learned ?? '—',
                'attachment' => $entry->attachment_path ? basename($entry->attachment_path) : null,
                'submitted' => $entry->submitted_at?->format('d M Y, g:i A') ?? 'Not submitted',
                'verified' => $entry->verified_at?->format('d M Y, g:i A'),
                'task' => $entry->tasks_description,
                'hours' => (float) $entry->working_hours,
                'status' => $entry->entry_status->label(),
                'comment' => $entry->sv_comment ?? '—',
            ])->all(),
            'stats' => [
                ['icon' => 'book', 'label' => 'Total entries', 'value' => (string) $submitted->count(), 'hint' => 'Target 120 working days'],
                ['icon' => 'check-circle', 'label' => 'Verified', 'value' => (string) $all->where('entry_status', LogbookStatus::Verified)->count(), 'hint' => 'By '.($placement?->companySupervisor?->full_name ?? 'your company supervisor')],
                ['icon' => 'clock', 'label' => 'Pending', 'value' => (string) $all->where('entry_status', LogbookStatus::Submitted)->count(), 'hint' => 'Awaiting verification'],
                ['icon' => 'alert', 'label' => 'Returned', 'value' => (string) $all->where('entry_status', LogbookStatus::Returned)->count(), 'hint' => 'Needs correction'],
            ],
            'weeks' => $weeks,
            'statuses' => collect(LogbookStatus::cases())->mapWithKeys(fn (LogbookStatus $case): array => [$case->value => $case->label()])->all(),
            'hasPlacement' => $placement !== null,
            'placementLabel' => $placement ? 'Week '.$placement->currentWeek().' · Placement at '.$placement->company->company_name : 'You have no active placement yet',
        ]);
    }

    /**
     * Save a day's entry. Re-submitting a date that is still a draft,
     * pending or returned updates that entry ("Fix & Resubmit").
     */
    public function store(StoreLogbookEntryRequest $request): RedirectResponse
    {
        $placement = $this->placement($request);

        if (! $placement) {
            return redirect()->route('student.logbook.index')->with('error', 'You can fill in the logbook once you have an approved placement.');
        }
        $isDraft = $request->input('action') === 'draft';

        DB::transaction(function () use ($request, $placement, $isDraft): void {
            $entry = $placement->logbookEntries()->whereDate('entry_date', $request->validated('date'))->first()
                ?? new LogbookEntry(['placement_id' => $placement->placement_id, 'entry_date' => $request->validated('date')]);
            $isResubmission = $entry->exists && $entry->entry_status === LogbookStatus::Returned;

            $entry->fill([
                'working_hours' => $request->validated('hours'),
                'tasks_description' => $request->validated('tasks'),
                'skills_learned' => $request->validated('lessons'),
                'entry_status' => $isDraft ? LogbookStatus::Draft : LogbookStatus::Submitted,
                'submitted_at' => $isDraft ? null : now(),
                'sv_comment' => $isDraft ? $entry->sv_comment : null,
            ]);

            if ($request->hasFile('attachment')) {
                $entry->attachment_path = $request->file('attachment')->store("logbook/{$placement->placement_id}");
            }

            $entry->save();

            if (! $isDraft && $placement->companySupervisor) {
                UserNotification::send(
                    $placement->companySupervisor->user_id,
                    'Logbook '.($isResubmission ? 'resubmitted by ' : 'new submission from ').$placement->student->full_name,
                    $placement->student->full_name.' submitted the logbook for '.$entry->entry_date->format('l, d M Y').'. It needs your verification.',
                    $isResubmission ? 'logbook_resubmitted' : 'logbook_submitted',
                    $entry->entry_id,
                    [
                        'Submission type' => $isResubmission ? 'Resubmitted' : 'New submission',
                        'Intern' => $placement->student->full_name.' ('.$placement->student->matric_no.')',
                        'Date' => $entry->entry_date->format('l, d F Y'),
                        'Working hours' => rtrim(rtrim(number_format((float) $entry->working_hours, 1), '0'), '.').' hours',
                        'Tasks / activities' => str($entry->tasks_description)->limit(300)->toString(),
                        'Skills learned' => $entry->skills_learned,
                    ],
                    route('supervisor.logbook.index'),
                );
                UserNotification::send(
                    $placement->companySupervisor->user_id,
                    'Logbook revision event recorded',
                    ($isResubmission ? 'Resubmitted' : 'New submission').' for '.$entry->entry_date->format('d M Y').'.',
                    'logbook_history',
                    $entry->entry_id,
                    ['Event' => $isResubmission ? 'Resubmitted' : 'New submission', 'Status' => 'Submitted', 'Comment' => null],
                    route('supervisor.logbook.index'),
                );
            }
        });

        return redirect()->route('student.logbook.index')->with('status', $isDraft
            ? 'Logbook entry saved as draft.'
            : 'Logbook entry submitted for verification.');
    }

    /**
     * "Export PDF": the logbook (with the current filters) as a PDF.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $placement = $this->placement($request);

        if (! $placement) {
            return redirect()->route('student.logbook.index')->with('error', 'There is no logbook to export until you have an approved placement.');
        }

        $placement->load(['student', 'company', 'branch', 'companySupervisor', 'lecturer']);
        $entries = $this->filter($request, $placement->logbookEntries()->orderBy('entry_date')->get(), $placement);

        return Pdf::loadView('student.logbook.pdf', [
            'placement' => $placement,
            'entries' => $entries,
            'totalHours' => (float) $entries->sum('working_hours'),
        ])->setPaper('a4', 'landscape')->download('Logbook_'.$placement->student->matric_no.'.pdf');
    }

    /**
     * Apply the search, week and status filters from the query string.
     *
     * @param  Collection<int, LogbookEntry>  $entries
     * @return Collection<int, LogbookEntry>
     */
    private function filter(Request $request, Collection $entries, ?Placement $placement): Collection
    {
        $search = mb_strtolower(trim((string) $request->query('q')));
        $week = (int) $request->query('week');
        $status = LogbookStatus::tryFrom((string) $request->query('status'));

        return $entries
            ->when($search !== '', fn (Collection $rows) => $rows->filter(fn (LogbookEntry $entry): bool => str_contains(mb_strtolower($entry->tasks_description.' '.$entry->skills_learned), $search)))
            ->when($week > 0 && $placement, fn (Collection $rows) => $rows->filter(fn (LogbookEntry $entry): bool => $placement->currentWeek($entry->entry_date) === $week))
            ->when($status, fn (Collection $rows) => $rows->where('entry_status', $status))
            ->values();
    }
}
