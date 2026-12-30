<x-layouts.portal portal="admin" title="Current Interns">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Dashboard', 'Current Interns']"
        title="Students Interning"
        :description="$faculty.' · Session '.$session.' · '.$total.' students (approved placements, ongoing or completed)'"
        :back="route('admin.dashboard')"
        back-label="Back to dashboard"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.placements.index')">Placement Approvals</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.interns.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search student, matric no. or company…" />
        <x-ui.filter-select name="state" label="All states" :options="$states" />
    </form>

    <x-ui.table :headers="['Student' => '', 'Company · Branch' => 'w-64', 'State' => 'w-32', 'Faculty supervisor' => 'w-48', 'Period' => 'w-56', 'Status' => 'w-28']">
        @forelse ($interns as $intern)
            <tr>
                <td>
                    <div class="flex min-w-0 flex-col">
                        <span class="font-semibold">{{ $intern['name'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">{{ $intern['matric_no'] }} · {{ $intern['programme'] }}</span>
                    </div>
                </td>
                <td>{{ $intern['company'] }}</td>
                <td>{{ $intern['state'] }}</td>
                <td>
                    @if ($intern['lecturer'])
                        {{ $intern['lecturer'] }}
                    @else
                        <span class="text-danger">Not assigned</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $intern['period'] }}</td>
                <td><x-ui.status-badge :status="$intern['status']" /></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-fg-secondary">No students interning in this session.</td>
            </tr>
        @endforelse
    </x-ui.table>
</x-layouts.portal>
