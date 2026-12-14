<x-layouts.portal portal="company" title="Internship Positions">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Internship Positions']"
        title="Internship Positions"
        description="Positions published here are visible to UTeM students."
    >
        <x-slot:actions>
            <x-ui.button :href="route('company.positions.create')">New Position</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('company.positions.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search positions…" />
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="branch" label="All branches" :options="$branches" />
            <x-ui.filter-select name="status" label="All status" :options="$statuses" />
        </div>
    </form>

    <x-ui.table :headers="['Position' => '', 'Branch' => 'w-42.5', 'Deadline' => 'w-32.5', 'Applicants' => 'w-27.5', 'Status' => 'w-27.5', '' => 'w-47.5']">
        @foreach ($positions as $position)
            <tr>
                <td>
                    <p class="font-semibold">{{ $position['title'] }}</p>
                    <p class="text-small font-medium text-fg-secondary">
                        {{ $position['skills'] }} · {{ trans_choice(':count vacancy|:count vacancies', $position['vacancies']) }}
                    </p>
                </td>
                <td>{{ $position['branch_label'] }}</td>
                <td class="whitespace-nowrap">{{ $position['deadline'] }}</td>
                <td>{{ $position['applicants'] }}</td>
                <td><x-ui.status-badge :status="$position['status']" /></td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.button variant="secondary" :href="route('company.positions.edit', $position['id'])">Edit</x-ui.button>
                        {{-- TODO: wire these to status-change endpoints. --}}
                        <x-ui.button variant="ghost">
                            {{ match ($position['status']) { 'Open' => 'Close', 'Closed' => 'Reopen', default => 'Publish' } }}
                        </x-ui.button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts.portal>
