<x-layouts.portal portal="lecturer" :title="$student['name']">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'My Students', $student['name']]"
        :title="$student['name']"
        :description="$student['matric_no'].' · '.$student['programme'].' · '.$student['position'].' at '.$student['company']"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('lecturer.visits.index', ['student' => $student['id']]).'#record-visit'">Schedule Visit</x-ui.button>
            <x-ui.button :href="'mailto:'.$student['email']">Message Student</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($student['stats'] as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.card title="Placement information">
                <x-slot:actions>
                    <x-ui.status-badge :status="$student['status']" />
                </x-slot:actions>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($student['placement'] as $label => $value)
                        <x-ui.detail :label="$label">{{ $value }}</x-ui.detail>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Progress reports">
                <x-ui.timeline :items="$student['reports']" />
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Logbook status">
                @foreach (['Verified' => 'success', 'Pending' => 'warning', 'Returned' => 'danger'] as $label => $tone)
                    <x-ui.progress
                        :label="$label"
                        :caption="$student['logbook_status'][$label]"
                        :value="$student['logbook_status'][$label]"
                        :max="$student['logbook_status']['total']"
                        :tone="$tone"
                    />
                @endforeach
            </x-ui.card>

            <x-ui.card title="Company evaluation">
                <x-ui.alert tone="info" icon="alert">
                    Company supervisor evaluation will be available after the internship ends.
                </x-ui.alert>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
