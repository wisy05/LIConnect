<x-layouts.portal portal="supervisor" title="Logbook Status Monitoring">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Notifications']"
        title="Logbook Status Monitoring"
        description="Track the verification status of every intern’s logbook."
        :back="$backUrl"
    />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <x-ui.card title="Status by intern" class="min-w-0">
            <x-ui.table :headers="['Intern' => '', 'Pending' => 'w-25', 'Verified' => 'w-25', 'Returned' => 'w-25', 'Last entry' => 'w-32.5']">
                @foreach ($interns as $intern)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.avatar :initials="$intern['initials']" />
                                <div class="flex min-w-0 flex-col">
                                    <span class="font-semibold">{{ $intern['name'] }}</span>
                                    <span class="text-small font-medium text-fg-secondary">{{ $intern['programme'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td><x-ui.badge :status="$intern['pending'] ? 'warning' : 'neutral'">{{ $intern['pending'] }}</x-ui.badge></td>
                        <td><x-ui.badge status="success">{{ $intern['verified'] }}</x-ui.badge></td>
                        <td><x-ui.badge :status="$intern['returned'] ? 'danger' : 'neutral'">{{ $intern['returned'] }}</x-ui.badge></td>
                        <td class="whitespace-nowrap">{{ $intern['last_entry'] }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.card title="Notifications" subtitle="New submissions that need verification">
            <x-slot:actions>
                <form method="POST" action="{{ route('supervisor.notifications.read-all') }}">
                    @csrf
                    <x-ui.button type="submit" variant="ghost">Mark all read</x-ui.button>
                </form>
            </x-slot:actions>

            <ul class="flex flex-col">
                @foreach ($notifications as $notification)
                    <x-ui.list-item :icon="$notification['icon']" :tone="$notification['tone']" :title="$notification['title']" :text="$notification['text']" :href="$notification['url']">
                        <x-ui.status-badge :status="$notification['status']" />
                    </x-ui.list-item>
                @endforeach
            </ul>
        </x-ui.card>
    </div>
</x-layouts.portal>
