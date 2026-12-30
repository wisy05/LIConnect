<x-layouts.portal portal="supervisor" title="Logbook Status Monitoring">

    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Notifications']"
        title="Logbook Status Monitoring"
        description="Track the verification status of every intern’s logbook."
        :back="$backUrl"
    />

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card
                :icon="$stat['icon']"
                :label="$stat['label']"
                :value="$stat['value']"
                :hint="$stat['hint']"
            />
        @endforeach
    </div>

    {{-- Main Content --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">

        {{-- Status by Intern --}}
        <x-ui.card title="Status by intern" class="min-w-0">

            <x-ui.table :headers="[
                'Intern' => '',
                'Pending' => 'w-25',
                'Verified' => 'w-25',
                'Returned' => 'w-25',
                'Last entry' => 'w-32.5'
            ]">

                @foreach ($interns as $intern)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.avatar :initials="$intern['initials']" />

                                <div class="flex min-w-0 flex-col">
                                    <span class="font-semibold">
                                        {{ $intern['name'] }}
                                    </span>

                                    <span class="text-small font-medium text-fg-secondary">
                                        {{ $intern['programme'] }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <td>
                            <x-ui.badge :status="$intern['pending'] ? 'warning' : 'neutral'">
                                {{ $intern['pending'] }}
                            </x-ui.badge>
                        </td>

                        <td>
                            <x-ui.badge status="success">
                                {{ $intern['verified'] }}
                            </x-ui.badge>
                        </td>

                        <td>
                            <x-ui.badge :status="$intern['returned'] ? 'danger' : 'neutral'">
                                {{ $intern['returned'] }}
                            </x-ui.badge>
                        </td>

                        <td class="whitespace-nowrap">
                            {{ $intern['last_entry'] }}
                        </td>
                    </tr>
                @endforeach

            </x-ui.table>

        </x-ui.card>


        {{-- Notifications --}}
        <x-ui.card
            title="Notifications"
            subtitle="New submissions that need verification"
        >

            <x-slot:actions>
                <form method="POST"
                      action="{{ route('supervisor.notifications.read-all') }}">
                    @csrf

                    <x-ui.button type="submit" variant="ghost">
                        Mark all read
                    </x-ui.button>
                </form>
            </x-slot:actions>


            <ul class="flex flex-col gap-3">

                @forelse ($notifications as $notification)

                    @php
                        $isRead = (bool) ($notification['is_read'] ?? false);
                    @endphp

                    {{-- Individual Notification --}}
                    <li
                        class="relative overflow-hidden rounded-lg p-4"
                        style="{{ $isRead
                            ? 'background: #ffffff; border: 1px solid #e5e7eb;'
                            : 'background: #edf8f1; border: 1px solid #ccebd5;' }}"
                    >

                        {{-- Green left stripe for unread notifications --}}
                        @unless ($isRead)
                            <div
                                style="position:absolute; left:0; top:0; bottom:0; width:4px; background:#16a34a;">
                            </div>
                        @endunless


                        {{-- Notification Information --}}
                        <div class="flex items-start justify-between gap-3">

                            <div class="min-w-0 flex-1">

                                <h3 class="font-semibold text-fg">
                                    {{ $notification['title'] }}
                                </h3>

                                <p class="mt-1 text-sm text-fg-secondary">
                                    {{ $notification['text'] }}
                                </p>

                                <p class="mt-2 text-xs text-fg-secondary">
                                    {{ $notification['date'] ?? 'Date unavailable' }}
                                </p>

                                @if (!empty($notification['entry_status']))
                                    <div class="mt-2">
                                        <x-ui.status-badge
                                            :status="$notification['entry_status']"
                                        />
                                    </div>
                                @endif

                            </div>


                            {{-- Read / New Badge --}}
                            <div class="shrink-0">

                                @if ($isRead)
                                    <x-ui.badge status="neutral">
                                        Read
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge status="success">
                                        New
                                    </x-ui.badge>
                                @endif

                            </div>

                        </div>


                        {{-- Notification Actions --}}
                        <div class="mt-4 flex flex-wrap items-center justify-end gap-2">

                            {{-- Mark as Read --}}
                            @unless ($isRead)

                                <form
                                    method="POST"
                                    action="{{ route('supervisor.notifications.read', $notification['id']) }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="rounded-lg border border-success px-4 py-2 text-sm font-semibold text-success hover:bg-success-soft"
                                    >
                                        Mark as read
                                    </button>

                                </form>

                            @endunless


                            {{-- Open Notification --}}
                            <a
                                href="{{ $notification['url'] }}"
                                class="rounded-lg border border-line bg-surface px-4 py-2 text-sm font-semibold text-fg hover:bg-surface-secondary"
                            >
                                Open
                            </a>

                        </div>

                    </li>

                @empty

                    {{-- Empty Notification State --}}
                    <li class="rounded-xl border border-line bg-surface-secondary px-4 py-8 text-center">

                        <p class="font-medium text-fg">
                            No notifications yet.
                        </p>

                        <p class="mt-1 text-sm text-fg-secondary">
                            New logbook submissions will appear here.
                        </p>

                    </li>

                @endforelse

            </ul>

        </x-ui.card>

    </div>

</x-layouts.portal>
