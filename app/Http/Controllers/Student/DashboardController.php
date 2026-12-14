<?php

namespace App\Http\Controllers\Student;

use App\Enums\ApplicationStatus;
use App\Enums\LogbookStatus;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Models\LogbookEntry;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ResolvesStudent;

    /**
     * Icon + tone for each NOTIFICATION.notif_type shown on the dashboard.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const NOTIFICATION_STYLES = [
        'logbook_returned' => ['alert', 'danger'],
        'logbook_verified' => ['check-circle', 'success'],
        'report_reviewed' => ['check-circle', 'success'],
        'visit_scheduled' => ['calendar', 'primary'],
        'application' => ['send', 'primary'],
    ];

    /**
     * STU-01 · Dashboard.
     */
    public function __invoke(Request $request): View
    {
        $student = $this->student($request);
        $placement = $this->placement($request);

        $applications = $student->applications()->with('position.company')->get();
        $awaitingReply = $applications->filter(fn ($application): bool => in_array($application->application_status, [ApplicationStatus::Pending, ApplicationStatus::Shortlisted, ApplicationStatus::Interview], true));
        $accepted = $applications->firstWhere('application_status', ApplicationStatus::Accepted);

        $logbook = $placement?->logbookEntries()->where('entry_status', '!=', LogbookStatus::Draft)->orderByDesc('entry_date')->get() ?? collect();
        $reportCount = $placement?->progressReports()->count() ?? 0;
        $schedule = $placement?->reportSchedule() ?? [];
        $nextReport = $schedule[$reportCount] ?? null;
        $week = $placement?->currentWeek() ?? 0;
        $totalWeeks = $placement?->totalWeeks() ?? 24;
        $isOngoing = $placement?->placement_status === PlacementStatus::Active;

        return view('student.dashboard.index', [
            'greetingName' => $student->preferredName(),
            'stats' => [
                ['icon' => 'send', 'label' => 'Applications sent', 'value' => (string) $applications->count(), 'hint' => $awaitingReply->count().' pending company reply'],
                ['icon' => 'check-circle', 'label' => 'Placement', 'value' => $placement ? ($isOngoing ? 'Confirmed' : 'Pending') : 'Not yet', 'hint' => $placement ? $placement->company->shortName().' · '.($placement->branch?->branch_name ?? '—') : 'Apply to companies to get placed'],
                ['icon' => 'book', 'label' => 'Logbook entries', 'value' => $logbook->count().' / 120', 'hint' => $logbook->where('entry_status', LogbookStatus::Returned)->count().' returned for correction'],
                ['icon' => 'chart', 'label' => 'Progress reports', 'value' => $reportCount.' / '.max(4, count($schedule)), 'hint' => $nextReport ? 'Next due '.$nextReport['due']->format('d M Y') : 'All reports submitted'],
            ],
            'journey' => [
                ['label' => 'Apply', 'caption' => trans_choice(':count application|:count applications', $applications->count()), 'state' => $applications->isNotEmpty() ? 'done' : 'current'],
                ['label' => 'Offer accepted', 'caption' => $accepted?->position->company->shortName() ?? 'Waiting for offers', 'state' => $accepted ? 'done' : ($applications->isNotEmpty() ? 'current' : 'upcoming')],
                ['label' => 'Placement confirmed', 'caption' => $isOngoing ? 'By admin' : 'Awaiting admin', 'state' => $isOngoing ? 'done' : ($placement ? 'current' : 'upcoming')],
                ['label' => 'Internship ongoing', 'caption' => $isOngoing ? "Week {$week} of {$totalWeeks}" : '—', 'state' => $isOngoing ? 'current' : 'upcoming'],
                ['label' => 'Evaluation', 'caption' => 'Company & lecturer', 'state' => 'upcoming'],
            ],
            'logbook' => $logbook->take(4)->map(fn (LogbookEntry $entry): array => [
                'date' => $entry->entry_date->format('d M Y'),
                'task' => $entry->tasks_description,
                'hours' => (float) $entry->working_hours,
                'status' => $entry->entry_status->label(),
            ])->all(),
            'placement' => $placement ? [
                'Company' => $placement->company->company_name.($placement->branch ? ' ('.$placement->branch->branch_name.')' : ''),
                'Duration' => $placement->start_date->format('d M Y').' – '.$placement->end_date->format('d M Y'),
                'Company supervisor' => $placement->companySupervisor ? $placement->companySupervisor->full_name.' · '.$placement->companySupervisor->phone_no : 'Not assigned yet',
                'Faculty supervisor' => $placement->lecturer ? $placement->lecturer->full_name.' · '.$placement->lecturer->faculty : 'Not assigned yet',
            ] : ['Company' => 'No placement yet'],
            'progress' => ['week' => $week, 'total' => $totalWeeks],
            'notifications' => $request->user()->appNotifications()->latest('created_at')->limit(3)->get()
                ->map(fn (UserNotification $notification): array => [
                    'icon' => self::NOTIFICATION_STYLES[$notification->notif_type][0] ?? 'bell',
                    'tone' => self::NOTIFICATION_STYLES[$notification->notif_type][1] ?? 'primary',
                    'title' => $notification->title,
                    'text' => $notification->message,
                    'time' => $notification->created_at->shortAbsoluteDiffForHumans(),
                ])->all(),
        ]);
    }
}
