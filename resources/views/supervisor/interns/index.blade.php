<x-layouts.portal portal="supervisor" title="My Interns">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'My Interns']"
        title="My Interns"
        description="Interns assigned to you for Session 2026/2027."
    />

    <form method="GET" action="{{ route('supervisor.interns.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search intern…" />
        <x-ui.filter-select name="status" label="All status" :options="$statuses" />
    </form>

    <x-ui.table :headers="['Intern' => '', 'Programme / Faculty' => 'w-42.5', 'Internship period' => 'w-47.5', 'Faculty supervisor' => 'w-42.5', 'Logbook' => 'w-25', 'Status' => 'w-27.5', '' => 'w-25']">
        @foreach ($interns as $intern)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$intern['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $intern['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $intern['phone'] }}</span>
                        </div>
                    </div>
                </td>
                <td>{{ $intern['programme'] }} · {{ $intern['faculty'] }}</td>
                <td class="whitespace-nowrap">{{ $intern['period'] }}</td>
                <td>{{ $intern['faculty_supervisor'] }}</td>
                <td class="whitespace-nowrap">{{ $intern['logbook'] }}</td>
                <td><x-ui.status-badge :status="$intern['status']" /></td>
                <td><x-ui.button variant="secondary" :href="route('supervisor.interns.show', $intern['id'])">View</x-ui.button></td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts.portal>
