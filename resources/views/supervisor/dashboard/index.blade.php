<x-layouts.portal portal="supervisor" title="Dashboard">

    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Dashboard']"
        :title="'Hello, '.$greeting.' 👋'"
        :description="$summary"
    />

    {{-- Dashboard Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card
                :icon="$stat['icon']"
                :label="$stat['label']"
                :value="$stat['value']"
                :hint="$stat['hint']"
            />
        @endforeach
    </div>

    {{-- Dashboard Main Content --}}
    <div class="grid grid-cols-1 items-start gap-6">

        {{-- Logbook Entries Waiting for Verification --}}
        <x-ui.card title="Logbook entries waiting for you">

            <x-slot:actions>
                <x-ui.button
                    variant="secondary"
                    :href="route('supervisor.logbook.index')"
                >
                    Verify all
                </x-ui.button>
            </x-slot:actions>

            <x-ui.table :headers="[
                'Intern' => 'w-44.5',
                'Date' => 'w-24.5',
                'Task summary' => '',
                'Status' => 'w-24.5',
                '' => 'w-24.5'
            ]">

                @foreach ($pending as $entry)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">

                                <x-ui.avatar :initials="$entry['initials']" />

                                <div class="flex min-w-0 flex-col">
                                    <span class="font-semibold">
                                        {{ $entry['name'] }}
                                    </span>

                                    <span class="text-small font-medium text-fg-secondary">
                                        {{ $entry['programme'] }}
                                    </span>
                                </div>

                            </div>
                        </td>

                        <td class="whitespace-nowrap">
                            {{ $entry['date'] }}
                        </td>

                        <td>
                            {{ $entry['task'] }}
                        </td>

                        <td>
                            <x-ui.status-badge :status="$entry['status']" />
                        </td>

                        <td>
                            <x-ui.button
                                variant="secondary"
                                :href="route('supervisor.logbook.index', ['entry' => $entry['id']])"
                            >
                                Review
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach

            </x-ui.table>

        </x-ui.card>

        {{-- Verification Progress --}}
        <x-ui.card title="Verification this month">

            <x-ui.progress
                label="Verified"
                :caption="$verification['verified'].' / '.$verification['total']"
                :value="$verification['verified']"
                :max="$verification['total']"
                tone="success"
            />

            <x-ui.progress
                label="Returned"
                :caption="$verification['returned']"
                :value="$verification['returned']"
                :max="$verification['total']"
                tone="danger"
            />

        </x-ui.card>

    </div>

</x-layouts.portal>
