<x-layouts.portal portal="supervisor" title="Performance Evaluation">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Performance Evaluation']"
        title="Performance Evaluation"
        description="Evaluations you have submitted are stored for future reference."
    />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <x-ui.table :headers="['Intern' => '', 'Internship period' => 'w-50', 'Score' => 'w-27.5', 'Submitted' => 'w-35', 'Status' => 'w-30', '' => 'w-40']">
        @foreach ($records as $record)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$record['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $record['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $record['meta'] }}</span>
                        </div>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ $record['period'] }}</td>
                <td>{{ $record['score'] ?? '—' }}</td>
                <td class="whitespace-nowrap">{{ $record['submitted'] ?? '—' }}</td>
                <td><x-ui.status-badge :status="$record['status']" /></td>
                <td>
                    <div class="flex items-center gap-2">
                        @if ($record['score'] === null)
                            <x-ui.button :href="route('supervisor.evaluations.create', $record['id'])">Evaluate</x-ui.button>
                        @else
                            <x-ui.button variant="secondary" :href="route('supervisor.evaluations.show', $record['id'])">View</x-ui.button>
                            <x-ui.button variant="ghost" :href="route('supervisor.evaluations.show', ['intern' => $record['id'], 'print' => 1])">PDF</x-ui.button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts.portal>
