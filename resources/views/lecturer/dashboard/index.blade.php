<x-layouts.portal portal="lecturer" title="Dashboard">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Dashboard']"
        :title="'Selamat pagi, '.$lecturer['first_name']"
        :description="$summary"
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <x-ui.card title="My students at a glance" class="min-w-0">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('lecturer.students.index')">View all</x-ui.button>
            </x-slot:actions>

            <x-ui.table :headers="['Student' => '', 'Company / Location' => 'w-55', 'Logbook' => 'w-27.5', 'Status' => 'w-32']">
                @foreach ($students as $student)
                    <tr>
                        <td>
                            <a href="{{ route('lecturer.students.show', $student['id']) }}" class="flex items-center gap-2 hover:text-primary">
                                <x-ui.avatar :initials="$student['initials']" />
                                <span class="flex min-w-0 flex-col">
                                    <span class="font-semibold">{{ $student['name'] }}</span>
                                    <span class="text-small font-medium text-fg-secondary">{{ $student['programme'] }}</span>
                                </span>
                            </a>
                        </td>
                        <td>{{ $student['location'] }}</td>
                        <td>{{ $student['logbook'] }}</td>
                        <td><x-ui.status-badge :status="$student['status']" /></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Upcoming supervision visits">
                <ul class="flex flex-col">
                    @forelse ($visits as $visit)
                        <x-ui.list-item :icon="$visit['icon']" :title="$visit['title']" :text="$visit['text']">
                            <x-ui.status-badge :status="$visit['mode']" />
                        </x-ui.list-item>
                    @empty
                        <li class="py-3 text-body text-fg-secondary">
                            No upcoming visits.
                            <a href="{{ route('lecturer.visits.index') }}" class="font-semibold text-primary hover:underline">Plan a visit</a>
                        </li>
                    @endforelse
                </ul>
            </x-ui.card>

            <x-ui.card :title="'Claim summary '.$claims['year']">
                <x-ui.progress
                    label="Claimed this session"
                    :caption="'RM '.number_format($claims['claimed'])"
                    :value="$claims['paid']"
                    :max="$claims['claimed']"
                />
                <dl class="grid grid-cols-2 gap-4">
                    <x-ui.detail label="Paid">RM {{ number_format($claims['paid']) }}</x-ui.detail>
                    <x-ui.detail label="Pending">RM {{ number_format($claims['pending']) }}</x-ui.detail>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
