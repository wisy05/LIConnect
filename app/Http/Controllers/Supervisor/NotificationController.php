<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\LogbookStatus;
use App\Http\Controllers\Concerns\RemembersNotificationsReturnUrl;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\Concerns\ResolvesSupervisor;
use App\Models\LogbookEntry;
use App\Models\Placement;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use RemembersNotificationsReturnUrl, ResolvesSupervisor;

    /**
     * CSV-06 · Logbook Status Monitoring & Notifications.
     */
    public function index(Request $request): View
    {
        $interns = $this->interns($request)
            ->with(['student.user', 'logbookEntries'])
            ->orderBy('start_date')
            ->get();

        $entries = $interns->flatMap->logbookEntries;

        $notifications = $request->user()
            ->appNotifications()
            ->where('notif_type', '!=', 'logbook_history')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $entryStatuses = LogbookEntry::query()
            ->whereKey(
                $notifications
                    ->whereIn('notif_type', [
                        'logbook_submitted',
                        'logbook_resubmitted'
                    ])
                    ->pluck('reference_id')
                    ->filter()
            )
            ->pluck('entry_status', 'entry_id');

        return view('supervisor.notifications.index', [
            'backUrl' => $this->notificationsBackUrl($request),

            'stats' => [
                [
                    'icon' => 'clock',
                    'label' => 'Pending',
                    'value' => (string) $entries->where('entry_status', LogbookStatus::Submitted)->count(),
                    'hint' => 'Requires your action'
                ],
                [
                    'icon' => 'check-circle',
                    'label' => 'Verified',
                    'value' => (string) $entries->where('entry_status', LogbookStatus::Verified)->count(),
                    'hint' => 'This session'
                ],
                [
                    'icon' => 'alert',
                    'label' => 'Returned',
                    'value' => (string) $entries->where('entry_status', LogbookStatus::Returned)->count(),
                    'hint' => 'Awaiting correction'
                ],
            ],

            'interns' => $interns->map(fn (Placement $placement): array => [
                'initials' => $placement->student->user->initials(),
                'name' => $placement->student->full_name,
                'programme' => $placement->student->programme,
                'pending' => $placement->logbookEntries->where('entry_status', LogbookStatus::Submitted)->count(),
                'verified' => $placement->logbookEntries->where('entry_status', LogbookStatus::Verified)->count(),
                'returned' => $placement->logbookEntries->where('entry_status', LogbookStatus::Returned)->count(),
                'last_entry' => $placement->logbookEntries->max('entry_date')?->format('d M') ?? '—',
            ])->values()->all(),

            'notifications' => $notifications->map(function (UserNotification $notification) use ($entryStatuses): array {
                $entryStatus = $entryStatuses[$notification->reference_id] ?? null;

                return [
                    'id' => $notification->getKey(),
                    'url' => route('notifications.show', $notification),
                    'title' => $notification->title ?? 'Notification',
                    'text' => trim(($notification->message ?? '').' · '.$notification->created_at->diffForHumans()),
                    'date' => $notification->created_at?->format('d M Y, g:i A') ?? 'Date unavailable',
                    'is_read' => (bool) $notification->is_read,
                    'entry_status' => $entryStatus?->label(),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * Mark one notification as read.
     */
    public function markRead(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->user_id,
            404
        );

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return redirect()->route('supervisor.notifications.index')
            ->with('status', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        $count = $request->user()
            ->appNotifications()
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return redirect()->route('supervisor.notifications.index')
            ->with('status', trans_choice(
                ':count notification marked as read.|:count notifications marked as read.',
                $count
            ));
    }
}
