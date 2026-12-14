<x-layouts.portal portal="company" title="Placements">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Placements']"
        title="Placements"
        description="Confirm accepted students as interns and assign a company supervisor."
    />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <x-ui.card title="Awaiting confirmation">
        <x-ui.table :headers="['Student' => '', 'Position' => 'w-47.5', 'Branch' => 'w-35', 'Start – End' => 'w-47.5', 'Company supervisor' => 'w-45', '' => 'w-32.5']">
            @foreach ($awaiting as $placement)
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
                    <td>{{ $placement['position'] }}</td>
                    <td>{{ $placement['branch_label'] }}</td>
                    <td class="whitespace-nowrap">{{ $placement['period'] }}</td>
                    <td>{{ $placement['supervisor'] }}</td>
                    <td><x-ui.button data-modal-open="confirm-{{ $placement['id'] }}">Confirm</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    <x-ui.card title="Active interns">
        <x-ui.table :headers="['Student' => '', 'Branch' => 'w-35', 'Company supervisor' => 'w-45', 'Faculty supervisor' => 'w-45', 'Status' => 'w-30']">
            @foreach ($active as $intern)
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <x-ui.avatar :initials="$intern['initials']" />
                            <div class="flex min-w-0 flex-col">
                                <span class="font-semibold">{{ $intern['name'] }}</span>
                                <span class="text-small font-medium text-fg-secondary">{{ $intern['position'] }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ $intern['branch'] }}</td>
                    <td>{{ $intern['company_supervisor'] }}</td>
                    <td>{{ $intern['faculty_supervisor'] }}</td>
                    <td><x-ui.status-badge :status="$intern['status']" /></td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>

    @foreach ($awaiting as $placement)
        <x-ui.modal :id="'confirm-'.$placement['id']" title="Confirm placement" :subtitle="$placement['name'].' · '.$placement['position']" width="max-w-140">
            <form method="POST" action="{{ route('company.placements.confirm', $placement['id']) }}" class="flex flex-col gap-4.5">
                @csrf

                <x-form.select name="branch" :id="'branch-'.$placement['id']" label="Branch" :options="$branches" :value="$placement['branch']" required />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form.input name="start_date" :id="'start-'.$placement['id']" type="date" icon="calendar" label="Start date" :value="$placement['start']" required />
                    <x-form.input name="end_date" :id="'end-'.$placement['id']" type="date" icon="calendar" label="End date" :value="$placement['end']" required />
                </div>
                <x-form.select name="supervisor" :id="'supervisor-'.$placement['id']" label="Company supervisor" :options="$supervisors" placeholder="Select a supervisor" required />

                <x-ui.alert tone="info">
                    The placement will be sent to the LI administrator for final approval and faculty supervisor assignment.
                </x-ui.alert>

                <div class="flex justify-end gap-3">
                    <x-ui.button variant="secondary" data-modal-close>Cancel</x-ui.button>
                    <x-ui.button type="submit">Confirm Placement</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-layouts.portal>
