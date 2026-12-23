<x-layouts.portal :portal="$portal" title="Notifications">
    <x-ui.page-header
        :breadcrumbs="[config('portals.'.$portal.'.label'), 'Notifications']"
        title="Notifications"
        :description="$unread > 0 ? trans_choice(':count unread notification|:count unread notifications', $unread) : 'You are all caught up.'"
        :back="$backUrl"
    >
        @if ($unread > 0)
            <x-slot:actions>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">Mark all as read</x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.card>
        <ul class="flex flex-col">
            @forelse ($notifications as $notification)
                <x-ui.list-item :icon="$notification['icon']" :tone="$notification['tone']" :title="$notification['title']" :text="$notification['text']" :href="$notification['url']">
                    <x-ui.status-badge :status="$notification['status']" />
                </x-ui.list-item>
            @empty
                <li class="py-10 text-center text-body text-fg-secondary">No notifications yet.</li>
            @endforelse
        </ul>
    </x-ui.card>
</x-layouts.portal>
