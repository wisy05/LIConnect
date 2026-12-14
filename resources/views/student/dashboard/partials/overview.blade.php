{{-- STU-01 body. Shared with the landing-page product preview. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($stats as $stat)
        <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
    @endforeach
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
    <div class="flex min-w-0 flex-col gap-6">
        <x-ui.card title="Internship journey" subtitle="Track every stage of your LI process">
            <x-ui.stepper :steps="$journey" />
        </x-ui.card>

        <x-ui.card title="Recent logbook entries" subtitle="Verified by your company supervisor">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('student.logbook.index')">Open logbook</x-ui.button>
            </x-slot:actions>

            <x-ui.table :headers="['Date' => 'w-30', 'Task summary' => '', 'Hours' => 'w-20', 'Status' => 'w-35']">
                @foreach ($logbook as $entry)
                    <tr>
                        <td class="whitespace-nowrap">{{ $entry['date'] }}</td>
                        <td>{{ $entry['task'] }}</td>
                        <td>{{ $entry['hours'] }}</td>
                        <td><x-ui.status-badge :status="$entry['status']" /></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    </div>

    <div class="flex min-w-0 flex-col gap-6">
        <x-ui.card title="My placement">
            <x-slot:actions>
                <x-ui.badge status="info">Ongoing</x-ui.badge>
            </x-slot:actions>

            <dl class="flex flex-col gap-3.5">
                @foreach ($placement as $label => $value)
                    <x-ui.detail :label="$label">{{ $value }}</x-ui.detail>
                @endforeach
            </dl>

            <x-ui.progress
                label="Internship progress"
                :caption="'Week '.$progress['week'].' / '.$progress['total']"
                :value="$progress['week']"
                :max="$progress['total']"
            />
        </x-ui.card>

        <x-ui.card title="Notifications">
            <ul class="flex flex-col">
                @foreach ($notifications as $notification)
                    <x-ui.activity-item
                        :icon="$notification['icon']"
                        :tone="$notification['tone']"
                        :title="$notification['title']"
                        :text="$notification['text']"
                        :time="$notification['time']"
                    />
                @endforeach
            </ul>
        </x-ui.card>
    </div>
</div>
