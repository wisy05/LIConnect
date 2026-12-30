<x-layouts.portal portal="admin" title="Faculty Supervisors">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Dashboard', 'Faculty Supervisors']"
        title="Faculty Supervisors"
        :description="$faculty.' · '.$total.' faculty supervisors (SVF)'"
        :back="route('admin.dashboard')"
        back-label="Back to dashboard"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.assignments.index')">Supervisor Assignment</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.supervisors.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search name or email…" />
    </form>

    <x-ui.table :headers="['Supervisor' => '', 'Phone' => 'w-36', 'Assigned state' => 'w-40', 'State choices' => 'w-72', 'Current students' => 'w-36', 'Status' => 'w-28']">
        @forelse ($lecturers as $lecturer)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$lecturer['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $lecturer['name'] }}</span>
                            <span class="text-small font-medium break-all text-fg-secondary">{{ $lecturer['email'] }} · {{ $lecturer['faculty'] }}</span>
                        </div>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ $lecturer['phone'] }}</td>
                <td>
                    @if ($lecturer['state'])
                        <x-ui.badge status="info">{{ $lecturer['state'] }}</x-ui.badge>
                    @else
                        <span class="text-fg-muted">Not assigned</span>
                    @endif
                </td>
                <td class="text-small">{{ $lecturer['choices'] }}</td>
                <td>{{ $lecturer['students'] }}</td>
                <td><x-ui.status-badge :status="$lecturer['status']" /></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-fg-secondary">No faculty supervisors found.</td>
            </tr>
        @endforelse
    </x-ui.table>
</x-layouts.portal>
