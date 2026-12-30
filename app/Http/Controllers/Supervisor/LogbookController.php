<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\LogbookStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Http\Requests\Supervisor\VerifyLogbookEntryRequest;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LogbookController extends Controller
{
    use ResolvesSupervisor;

    /**
     * Tab value => entry status shown in that tab (null = every non-draft).
     *
     * @var array<string, LogbookStatus|null>
     */
    private const TABS = [
        'pending' => LogbookStatus::Submitted,
        'verified' => LogbookStatus::Verified,
        'returned' => LogbookStatus::Returned,
        'all' => null,
    ];

    /**
     * CSV-05 · Logbook Verification (queue + selected entry).
     */
    public function index(Request $request): View
    {
        $all = $this->ownedByInterns(LogbookEntry::query(), $request)
            ->where('entry_status', '!=', LogbookStatus::Draft)
            ->with(['placement.student.user', 'placement.application.position'])
            ->orderByDesc('entry_date')
            ->get();

        $tab = array_key_exists((string) $request->query('status'), self::TABS) ? (string) $request->query('status') : 'pending';
        $search = mb_strtolower(trim((string) $request->query('q')));

        $entries = $all
            ->when(self::TABS[$tab], fn ($entries, LogbookStatus $status) => $entries->where('entry_status', $status))
            ->when($request->query('intern'), fn ($entries, string $intern) => $entries->where('placement_id', (int) $intern))
            ->when($search !== '', fn ($entries) => $entries->filter(fn (LogbookEntry $entry): bool => str_contains(mb_strtolower($entry->placement->student->full_name.' '.$entry->tasks_description), $search)))
            ->when($request->query('period', 'all') !== 'all', fn ($entries) => $entries->filter(fn (LogbookEntry $entry): bool => match ($request->query('period')) {
                'week' => $entry->entry_date->isSameWeek(today()),
                'month' => $entry->entry_date->isSameMonth(today()),
                default => true,
            }))
            ->values();

        $selected = $all->firstWhere('entry_id', (int) $request->query('entry')) ?? $entries->first();

        return view('supervisor.logbook.index', [
            'entries' => $entries->map(fn (LogbookEntry $entry): array => [
                'id' => $entry->entry_id,
                'initials' => $entry->placement->student->user->initials(),
                'name' => $entry->placement->student->full_name,
                'week' => 'Week '.$entry->placement->currentWeek($entry->entry_date),
                'date' => $entry->entry_date->format('d M'),
                'task' => $entry->tasks_description,
                'hours' => (float) $entry->working_hours,
                'status' => $entry->entry_status->label(),
            ])->all(),
            'entry' => $selected ? [
                'id' => $selected->entry_id,
                'title' => 'Entry · '.$selected->entry_date->format('d M Y'),
                'subtitle' => $selected->placement->student->full_name.' · '.$this->positionTitle($selected->placement),
                'status' => $selected->entry_status->label(),
                'hours' => (float) $selected->working_hours,
                'submitted' => $selected->submitted_at?->format('d M Y, g:i A') ?? '—',
                'details' => $selected->tasks_description,
                'skills' => $selected->skills_learned ?? '—',
                'comment' => $selected->sv_comment,
                'attachment' => $selected->attachment_path
                     ? [
                        'name' => basename($selected->attachment_path),
                        'meta' => 'Attachment',
                        'path' => $selected->attachment_path,
                      ]
                        : null,
                'can_decide' => $selected->entry_status === LogbookStatus::Submitted,
                'submission_type' => $this->submissionType($request, $selected),
                'history' => UserNotification::query()
                    ->where('user_id', $request->user()->user_id)
                    ->where('notif_type', 'logbook_history')
                    ->where('reference_id', $selected->entry_id)
                    ->orderBy('created_at')
                    ->get()
                    ->map(fn (UserNotification $event): array => [
                        'title' => data_get($event->details, 'Event', $event->title),
                        'status' => data_get($event->details, 'Status', '—'),
                        'comment' => data_get($event->details, 'Comment'),
                        'date' => $event->created_at?->format('d M Y, g:i A'),
                    ])->all(),
            ] : null,
            'tabs' => [
                'pending' => 'Pending ('.$all->where('entry_status', LogbookStatus::Submitted)->count().')',
                'verified' => 'Verified ('.$all->where('entry_status', LogbookStatus::Verified)->count().')',
                'returned' => 'Returned ('.$all->where('entry_status', LogbookStatus::Returned)->count().')',
                'all' => 'All',
            ],
            'interns' => $this->interns($request)->with('student')->get()
                ->mapWithKeys(fn (Placement $placement): array => [$placement->placement_id => $placement->student->full_name])
                ->all(),
            'periods' => ['week' => 'This week', 'month' => 'This month', 'all' => 'All time'],
        ]);
    }

    /**
     * Verify an entry, or return it to the intern with a comment.
     */
    public function verify(VerifyLogbookEntryRequest $request, int $entry): RedirectResponse
    {
        $logbookEntry = $this->pendingEntries($request)->findOrFail($entry);
        $verified = $request->validated('decision') === 'verify';

        DB::transaction(fn () => $this->decide($logbookEntry, $verified, $request->validated('comment'), $request->user()->user_id));

        return redirect()->route('supervisor.logbook.index')->with('status', $verified
            ? 'Logbook entry verified.'
            : 'Logbook entry returned to the intern for correction.');
    }

    /**
     * "Verify Selected": verify every ticked entry that is still pending.
     */
    public function verifyMany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*' => ['integer'],
        ], [
            'entries.required' => 'Select at least one entry to verify.',
        ]);

        $entries = $this->pendingEntries($request)->whereKey($validated['entries'])->get();

        DB::transaction(fn () => $entries->each(fn (LogbookEntry $entry) => $this->decide($entry, true, null, $request->user()->user_id)));

        return redirect()->route('supervisor.logbook.index')
            ->with('status', trans_choice(':count logbook entry verified.|:count logbook entries verified.', $entries->count()));
    }

    /**
     * Pending (submitted) entries of the supervisor's interns.
     *
     * @return Builder<LogbookEntry>
     */
    private function pendingEntries(Request $request): Builder
    {
        return $this->ownedByInterns(LogbookEntry::query(), $request)
            ->where('entry_status', LogbookStatus::Submitted)
            ->with('placement.student');
    }


    private function submissionType(Request $request, LogbookEntry $entry): string
    {
        $firstSubmission = UserNotification::query()
            ->where('user_id', $request->user()->user_id)
            ->where('notif_type', 'logbook_history')
            ->where('reference_id', $entry->entry_id)
            ->whereIn('details->Event', ['New submission', 'Resubmitted'])
            ->orderByDesc('created_at')
            ->first();

        return $firstSubmission && data_get($firstSubmission->details, 'Event') === 'Resubmitted'
            ? 'Resubmitted'
            : 'New submission';
    }

    private function decide(LogbookEntry $entry, bool $verified, ?string $comment, int $supervisorUserId): void
    {
        $entry->update([
            'entry_status' => $verified ? LogbookStatus::Verified : LogbookStatus::Returned,
            'sv_comment' => $comment,
            'verified_at' => $verified ? now() : null,
        ]);

        UserNotification::send(
            $supervisorUserId,
            'Logbook revision event recorded',
            ($verified ? 'Verified' : 'Returned').' logbook entry for '.$entry->entry_date->format('d M Y').'.',
            'logbook_history',
            $entry->entry_id,
            ['Event' => $verified ? 'Supervisor verified' : 'Supervisor returned', 'Status' => $verified ? 'Verified' : 'Returned', 'Comment' => $comment],
            route('supervisor.logbook.index'),
        );

        UserNotification::send(
            $entry->placement->student->user_id,
            'Logbook '.$entry->entry_date->format('d M').($verified ? ' verified' : ' returned'),
            $verified
                ? 'Your company supervisor verified your logbook entry.'
                : 'Your company supervisor returned your logbook entry. Please fix it and resubmit.',
            $verified ? 'logbook_verified' : 'logbook_returned',
            $entry->entry_id,
            [
                'Logbook date' => $entry->entry_date->format('l, d F Y'),
                'Decision' => $verified ? 'Verified' : 'Returned for correction',
                'Company supervisor' => $entry->placement->companySupervisor?->full_name,
                'Comment' => $comment,
            ],
            route('student.logbook.index'),
        );

        if (! $verified && $entry->placement->lecturer) {
            UserNotification::send(
                $entry->placement->lecturer->user_id,
                'Logbook returned · '.$entry->placement->student->full_name,
                'The company supervisor returned the logbook entry for '.$entry->entry_date->format('d M Y').' to the student for correction.',
                'logbook_returned',
                $entry->entry_id,
                [
                    'Student' => $entry->placement->student->full_name.' ('.$entry->placement->student->matric_no.')',
                    'Logbook date' => $entry->entry_date->format('l, d F Y'),
                    'Company supervisor' => $entry->placement->companySupervisor?->full_name,
                    'Comment' => $comment,
                ],
                route('lecturer.students.logbook', ['student' => $entry->placement_id, 'entry' => $entry->entry_id]),
            );
        }
    }
}
