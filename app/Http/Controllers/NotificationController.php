<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Icon and badge tone per NOTIFICATION.notif_type.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const STYLES = [
        'application' => ['send', 'primary'],
        'placement' => ['check-circle', 'success'],
        'logbook_submitted' => ['book', 'warning'],
        'logbook_reviewed' => ['book', 'success'],
        'logbook_verified' => ['check-circle', 'success'],
        'logbook_returned' => ['alert', 'danger'],
        'evaluation_submitted' => ['star', 'success'],
        'report_submitted' => ['file', 'warning'],
        'report_reviewed' => ['file', 'success'],
        'change_request' => ['repeat', 'warning'],
        'company_request' => ['building', 'primary'],
        'claim' => ['receipt', 'primary'],
        'visit' => ['map-pin', 'primary'],
        'evaluation' => ['star', 'primary'],
    ];

    /**
     * Text of the "Open" button per notification type.
     *
     * @var array<string, string>
     */
    private const ACTION_LABELS = [
        'application' => 'View application',
        'placement' => 'View placement',
        'logbook_submitted' => 'Open logbook',
        'logbook_reviewed' => 'Open logbook',
        'logbook_verified' => 'Open logbook',
        'logbook_returned' => 'Fix logbook entry',
        'evaluation_submitted' => 'View student',
        'report_submitted' => 'Review report',
        'report_reviewed' => 'View progress reports',
        'change_request' => 'View change request',
        'company_request' => 'View company request',
        'claim' => 'View claim',
        'visit' => 'View visits',
    ];

    /**
     * How many notifications the page lists.
     */
    private const LIMIT = 50;

    /**
     * Session key holding the page the user was on before opening notifications.
     */
    private const RETURN_KEY = 'notifications.return_to';

    /**
     * Notifications of the signed-in user (bell icon in the top bar).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->appNotifications()->latest('created_at')->limit(self::LIMIT)->get();

        return view('notifications.index', [
            'portal' => $user->role->portal(),
            'backUrl' => $this->returnUrl($request),
            'unread' => $notifications->where('is_read', false)->count(),
            'notifications' => $notifications->map(fn (UserNotification $notification): array => [
                'url' => route('notifications.show', $notification),
                'icon' => self::STYLES[$notification->notif_type][0] ?? 'bell',
                'tone' => self::STYLES[$notification->notif_type][1] ?? 'primary',
                'title' => $notification->title,
                'text' => trim(($notification->message ? $notification->message.' · ' : '').$notification->created_at->diffForHumans()),
                'status' => $notification->is_read ? 'Read' : 'New',
            ])->all(),
        ]);
    }

    /**
     * One notification in full (details + link to the related page). Opening
     * it marks it as read.
     */
    public function show(Request $request, UserNotification $notification): View
    {
        abort_unless($notification->user_id === $request->user()->user_id, 404);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return view('notifications.show', [
            'portal' => $request->user()->role->portal(),
            'notification' => [
                'icon' => self::STYLES[$notification->notif_type][0] ?? 'bell',
                'tone' => self::STYLES[$notification->notif_type][1] ?? 'primary',
                'title' => $notification->title,
                'message' => $notification->message,
                'details' => $notification->details ?? [],
                'received' => $notification->created_at->format('l, d M Y · g:i A').' ('.$notification->created_at->diffForHumans().')',
                'action_url' => $notification->action_url,
                'action_label' => self::ACTION_LABELS[$notification->notif_type] ?? 'Open related page',
            ],
        ]);
    }

    /**
     * Where "Back" on the notifications list leads: the page the user came
     * from (kept while they open notifications), else their dashboard.
     */
    private function returnUrl(Request $request): string
    {
        $previous = url()->previous();
        $path = trim((string) parse_url($previous, PHP_URL_PATH), '/');
        $isSameSite = str_starts_with($previous, $request->getSchemeAndHttpHost().'/');

        if ($isSameSite && $previous !== $request->fullUrl() && ! str_starts_with($path, 'notifications')) {
            $request->session()->put(self::RETURN_KEY, $previous);
        }

        return $request->session()->get(self::RETURN_KEY, route($request->user()->role->portal().'.dashboard'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $count = $request->user()->appNotifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('status', trans_choice(':count notification marked as read.|:count notifications marked as read.', $count));
    }
}
