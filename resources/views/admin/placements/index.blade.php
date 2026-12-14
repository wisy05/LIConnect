<x-layouts.portal portal="admin" title="Placement Approvals">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Placements']"
        title="Placement Approvals"
        description="Placements confirmed by companies that need final approval."
    >
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.placements.approve-many') }}">
                @csrf
                <x-ui.button type="submit" variant="success">Approve Selected</x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    @error('placement')
        <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
    @enderror

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <x-ui.table :headers="['Student' => '', 'Company & Branch' => 'w-40', 'Period' => 'w-36', 'Company SV' => 'w-30', 'Faculty SV' => 'w-32', 'Status' => 'w-28', '' => 'w-44']">
        @foreach ($placements as $placement)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$placement['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $placement['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $placement['programme'] }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="flex min-w-0 flex-col">
                        <span class="font-semibold">{{ $placement['company'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">{{ $placement['branch'] }}</span>
                    </div>
                </td>
                <td>{{ $placement['period'] }}</td>
                <td>{{ $placement['company_supervisor'] }}</td>
                <td>{{ $placement['faculty_supervisor'] ?? '—' }}</td>
                <td><x-ui.status-badge :status="$placement['status']" /></td>
                <td>
                    @if ($placement['status'] === 'Pending')
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('admin.placements.approve', $placement['id']) }}">
                                @csrf
                                <x-ui.button
                                    type="submit"
                                    variant="secondary"
                                    :disabled="$placement['faculty_supervisor'] === null"
                                    :title="$placement['faculty_supervisor'] === null ? 'Assign a faculty supervisor first' : null"
                                    class="disabled:cursor-not-allowed disabled:opacity-50"
                                >Approve</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('admin.placements.reject', $placement['id']) }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost">Reject</x-ui.button>
                            </form>
                        </div>
                    @else
                        <x-ui.button variant="secondary" :data-modal-open="'placement-'.$placement['id']">View</x-ui.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.alert tone="info" icon="alert">
        A faculty supervisor must be assigned before a placement can be approved.
        <a href="{{ route('admin.assignments.index') }}" class="font-semibold text-primary hover:underline">Go to Supervisor Assignment</a>
    </x-ui.alert>

    @foreach ($placements as $placement)
        @if ($placement['status'] !== 'Pending')
            <x-ui.modal :id="'placement-'.$placement['id']" :title="$placement['name']" :subtitle="$placement['programme'].' · '.$placement['status']">
                <dl class="grid grid-cols-2 gap-4">
                    <x-ui.detail label="Company">{{ $placement['company'] }}</x-ui.detail>
                    <x-ui.detail label="Branch">{{ $placement['branch'] }}</x-ui.detail>
                    <x-ui.detail label="Period">{{ $placement['period'] }}</x-ui.detail>
                    <x-ui.detail label="Company supervisor">{{ $placement['company_supervisor'] }}</x-ui.detail>
                    <x-ui.detail label="Faculty supervisor">{{ $placement['faculty_supervisor'] }}</x-ui.detail>
                </dl>
                <div class="flex justify-end">
                    <x-ui.button variant="secondary" data-modal-close>Close</x-ui.button>
                </div>
            </x-ui.modal>
        @endif
    @endforeach
</x-layouts.portal>
