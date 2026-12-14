<x-layouts.portal portal="lecturer" title="My Students">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'My Students']"
        title="My Students"
        description="Students assigned to you by the LI administrator."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="download" :href="route('lecturer.students.export')">Export List</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('lecturer.students.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search student, matric no. or company…" />
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="state" label="All states" :options="$states" />
            <x-ui.filter-select name="status" label="All status" :options="$statuses" />
        </div>
    </form>

    <x-ui.table :headers="['Student' => '', 'Company & Branch' => 'w-57.5', 'Period' => 'w-42.5', 'Logbook' => 'w-25', 'Last report' => 'w-32.5', 'Status' => 'w-27.5', '' => 'w-22']">
        @foreach ($students as $student)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$student['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $student['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $student['matric_no'] }} · {{ $student['programme'] }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="flex min-w-0 flex-col">
                        <span class="font-semibold">{{ $student['company'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">{{ $student['branch'] }}</span>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ $student['period'] }}</td>
                <td>{{ $student['logbook'] }}</td>
                <td>{{ $student['last_report'] }}</td>
                <td><x-ui.status-badge :status="$student['status']" /></td>
                <td><x-ui.button variant="secondary" :href="route('lecturer.students.show', $student['id'])">View</x-ui.button></td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts.portal>
