<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesSupervisor;

    /**
     * Icon + tone per NOTIFICATION.notif_type.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const NOTIFICATION_STYLES = [
        'logbook_submitted' => ['book', 'primary'],
        'logbook_resubmitted' => ['refresh-cw', 'success'],
        'evaluation_due' => ['star', 'warning'],
        'placement' => ['users', 'primary'],
        'visit_request' => ['calendar', 'warning'],
        'visit_response' => ['calendar-check', 'success'],
    ];

    /**
     * CSV-01 · Supervisor Dashboard.
     */
    public function __invoke(Request $request): View
    {
        $supervisor = $this->supervisor($request);
        $interns = $this->interns($request)->with(['student.user', 'evaluations'])->get();
        $active = $interns->where('placement_status', PlacementStatus::Active);
        $evaluationsDue = $interns->filter(fn (Placement $placement): bool => EvaluationController::isDue($placement));

        $entries = $this->ownedByInterns(LogbookEntry::query(), $request)->with('placement.student.user')->get();
        $pending = $entries->where('entry_status', LogbookStatus::Submitted)->sortByDesc('entry_date');
        $thisMonth = $entries->filter(fn (LogbookEntry $entry): bool => $entry->entry_date->isSameMonth(today()) && $entry->entry_status !== LogbookStatus::Draft);

        return view('supervisor.dashboard.index', [
            'greeting' => explode(' ', $supervisor->full_name)[0],
            'summary' => 'You are supervising '.trans_choice(':count intern|:count interns', $active->count()).' at '.$supervisor->company->company_name.'.',
            'stats' => [
                ['icon' => 'users', 'label' => 'Assigned interns', 'value' => (string) $active->count(), 'hint' => $interns->where('placement_status', PlacementStatus::Pending)->count().' starting soon'],
                ['icon' => 'book', 'label' => 'Logbooks to verify', 'value' => (string) $pending->count(), 'hint' => $pending->filter(fn (LogbookEntry $entry): bool => $entry->submitted_at?->isToday() ?? false)->count().' submitted today'],
                ['icon' => 'alert', 'label' => 'Returned for correction', 'value' => (string) $entries->where('entry_status', LogbookStatus::Returned)->count(), 'hint' => 'Waiting student fix'],
                ['icon' => 'star', 'label' => 'Evaluations due', 'value' => (string) $evaluationsDue->count(), 'hint' => $evaluationsDue->isNotEmpty() ? $evaluationsDue->pluck('student.full_name')->implode(', ') : 'None right now'],
            ],
            'pending' => $pending->take(4)->map(fn (LogbookEntry $entry): array => [
                'id' => $entry->entry_id,
                'initials' => $entry->placement->student->user->initials(),
                'name' => $entry->placement->student->full_name,
                'programme' => $entry->placement->student->programme,
                'date' => $entry->entry_date->format('d M'),
                'task' => $entry->tasks_description,
                'status' => $entry->entry_status->label(),
            ])->values()->all(),
            'notifications' => $request->user()->appNotifications()->latest('created_at')->limit(3)->get()
                ->map(fn (UserNotification $notification): array => [
                    'icon' => self::NOTIFICATION_STYLES[$notification->notif_type][0] ?? 'bell',
                    'tone' => self::NOTIFICATION_STYLES[$notification->notif_type][1] ?? 'primary',
                    'title' => $notification->title,
                    'text' => $notification->message,
                    'time' => $notification->created_at->shortAbsoluteDiffForHumans(),
                ])->all(),
            'verification' => [
                'verified' => $thisMonth->where('entry_status', LogbookStatus::Verified)->count(),
                'total' => max(1, $thisMonth->count()),
                'returned' => $thisMonth->where('entry_status', LogbookStatus::Returned)->count(),
            ],
        ]);
    }
}
