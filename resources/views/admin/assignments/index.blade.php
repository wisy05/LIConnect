@php
    $checked = array_map('intval', old('students', $selected));
@endphp

<x-layouts.portal portal="admin" title="Supervisor Assignment">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Supervisor Assignment']"
        title="Supervisor Assignment"
        :description="$faculty.' · '.$unassignedCount.' current students do not have a faculty supervisor yet.'"
    >
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.assignments.auto') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary" :disabled="$plan['students'] === 0">
                    Auto-allocate ({{ $plan['students'] }})
                </x-ui.button>
            </form>
            <x-ui.button type="submit" form="assign-form">Assign Selected</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <x-ui.card title="Students by state" subtitle="Current (pending and ongoing) placements of your faculty. Each faculty supervisor (SVF) supervises students in one state.">
            <x-ui.table :headers="['State' => '', 'Students' => 'w-24', 'Assigned' => 'w-40', 'SVF needed' => 'w-28', 'SVF in state' => 'w-28', 'Chosen by' => 'w-24']">
                @forelse ($stateRows as $row)
                    <tr>
                        <td>
                            <a href="{{ route('admin.assignments.index', ['state' => $row['state'], 'assignment' => 'unassigned']) }}" class="font-semibold text-primary hover:underline">{{ $row['state'] }}</a>
                        </td>
                        <td>{{ $row['students'] }}</td>
                        <td>
                            <x-ui.progress
                                :value="$row['assigned']"
                                :max="$row['students']"
                                :caption="$row['assigned'].' / '.$row['students']"
                                :tone="$row['assigned'] === $row['students'] ? 'success' : 'primary'"
                            />
                        </td>
                        <td>{{ $row['needed'] }}</td>
                        <td>
                            <x-ui.badge :status="$row['lecturers'] >= $row['needed'] ? 'success' : 'warning'">{{ $row['lecturers'] }}</x-ui.badge>
                        </td>
                        <td>{{ $row['preferring'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-fg-secondary">No current placements in your faculty yet.</td>
                    </tr>
                @endforelse
            </x-ui.table>

            @if ($withoutState > 0)
                <x-ui.alert tone="warning">{{ $withoutState }} placement(s) have a company branch without a state and cannot be grouped. Update the branch's state first.</x-ui.alert>
            @endif
        </x-ui.card>

        <x-ui.card title="Quota per supervisor">
            <div class="flex flex-col gap-1">
                <span class="text-h1 font-bold text-fg">{{ $quota }} <span class="text-body font-medium text-fg-secondary">students / SVF</span></span>
                <p class="text-small text-fg-secondary">
                    {{ $formula['students'] }} students ÷ {{ $formula['lecturers'] }} SVF = {{ $formula['lecturers'] > 0 ? number_format($formula['students'] / $formula['lecturers'], 2) : '—' }}, rounded up
                    @if ($formula['lecturers'] > 0 && $quota > (int) ceil($formula['students'] / max(1, $formula['lecturers'])))
                        and raised so that every state can be covered by whole supervisors
                    @endif
                    .
                </p>
            </div>
            <div class="flex flex-col gap-2 rounded-md bg-subtle p-3 text-small text-fg-secondary">
                <span class="font-semibold text-fg">Auto-allocate will</span>
                <span>• give {{ $plan['zones'] }} SVF(s) a state – their 1st, then 2nd, then 3rd choice while that state still needs SVFs, otherwise a state that is short of SVFs (spare SVFs join the busiest state);</span>
                <span>• assign {{ $plan['students'] }} student(s) to the least-loaded SVF of their state.</span>
                @if ($plan['left'] > 0)
                    <span class="font-semibold text-danger">{{ $plan['left'] }} student(s) would still need a supervisor.</span>
                @endif
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <div class="flex min-w-0 flex-col gap-6">
            <form method="GET" action="{{ route('admin.assignments.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
                <x-ui.search-input placeholder="Search student…" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.filter-select name="state" label="All states" :options="$states" />
                    <x-ui.filter-select name="assignment" label="All students" :options="$assignmentStatuses" />
                </div>
            </form>

            @error('students')
                <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
            @enderror

            <x-ui.table :headers="['' => 'w-12', 'Student' => '', 'Company' => 'w-56', 'State' => 'w-32', 'Faculty supervisor' => 'w-48']" data-assign-table>
                @forelse ($students as $student)
                    <tr>
                        <td>
                            @if ($student['lecturer'] === null && $student['state'] !== null)
                                <input
                                    type="checkbox"
                                    form="assign-form"
                                    name="students[]"
                                    value="{{ $student['id'] }}"
                                    aria-label="Select {{ $student['name'] }}"
                                    @checked(in_array($student['id'], $checked, true))
                                    class="size-4 rounded border-line-strong accent-primary"
                                >
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.avatar :initials="$student['initials']" />
                                <div class="flex min-w-0 flex-col">
                                    <span class="font-semibold">{{ $student['name'] }}</span>
                                    <span class="text-small font-medium text-fg-secondary">{{ $student['programme'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $student['company'] }}</td>
                        <td>{{ $student['state'] ?? '—' }}</td>
                        <td>
                            @if ($student['lecturer'])
                                <x-ui.badge status="success">{{ $student['lecturer'] }}</x-ui.badge>
                            @else
                                <x-ui.status-badge status="Not assigned" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-fg-secondary">No students match the filters.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </div>

        <div class="flex flex-col gap-6">
            <form id="assign-form" method="POST" action="{{ route('admin.assignments.store') }}">
                @csrf

                <x-ui.card title="Assign to lecturer">
                    <x-slot:subtitle>
                        <span data-assign-count>{{ count($checked) }}</span> students selected · one state at a time
                    </x-slot:subtitle>

                    <x-form.select
                        name="lecturer"
                        label="Faculty supervisor"
                        placeholder="Choose a supervisor"
                        :options="$selectableLecturers"
                        hint="Filter the list by state to see only supervisors of that state (or without a state yet)."
                    />

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Assign</x-ui.button>
                    </div>
                </x-ui.card>
            </form>

            <x-ui.card title="Supervisors and their state" :subtitle="count($lecturers).' SVF · quota '.$quota.' students each'">
                <div class="-mx-2 flex max-h-[36rem] flex-col gap-4 overflow-y-auto px-2">
                    @forelse ($lecturers as $lecturer)
                        @php($isZoneResult = session('zoneLecturer') === $lecturer['id'])
                        <div id="svf-{{ $lecturer['id'] }}" @class(['flex scroll-mt-24 flex-col gap-2 border-b border-line pb-3 last:border-b-0', 'rounded-md bg-primary-soft/40 px-2 pt-2' => $isZoneResult])>
                            <x-ui.progress
                                :label="$lecturer['name']"
                                :caption="$lecturer['students'].' / '.$quota"
                                :value="$lecturer['students']"
                                :max="$quota"
                                :tone="$lecturer['students'] > $quota ? 'danger' : ($lecturer['students'] === $quota ? 'success' : 'primary')"
                            />
                            <div class="flex flex-wrap items-center gap-2 text-small text-fg-secondary">
                                <span>Choices: <span class="font-medium text-fg">{{ $lecturer['choices'] }}</span></span>
                                <span>·</span>
                                @if ($lecturer['can_change_zone'])
                                    <form method="POST" action="{{ route('admin.assignments.zone', $lecturer['id']) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <label for="zone-{{ $lecturer['id'] }}">State:</label>
                                        <select id="zone-{{ $lecturer['id'] }}" name="state" class="rounded-md border border-line-strong bg-surface px-2 py-1 text-small text-fg">
                                            <option value="">Not set</option>
                                            @foreach ($stateOptions as $value => $label)
                                                <option value="{{ $value }}" @selected($lecturer['zone'] === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="font-semibold text-primary hover:underline">Save</button>
                                        @if ($isZoneResult && ! session('zoneError'))
                                            <span class="inline-flex items-center gap-1 font-semibold text-success" role="status">
                                                <x-icon name="check-circle" class="size-4" />
                                                Saved
                                            </span>
                                        @endif
                                    </form>
                                @else
                                    <span>State: <span class="font-medium text-fg">{{ $lecturer['zone'] }}</span></span>
                                @endif
                                @if ($lecturer['mixed'])
                                    <x-ui.badge status="warning">Students in several states</x-ui.badge>
                                @endif
                            </div>
                            @if ($isZoneResult && session('zoneError'))
                                <p class="text-small font-medium text-danger" role="alert">{{ session('zoneError') }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-small text-fg-secondary">No faculty supervisors in your faculty yet.</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
