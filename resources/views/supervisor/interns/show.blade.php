<x-layouts.portal portal="supervisor" :title="$intern['name']">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'My Interns', $intern['name']]"
        :title="$intern['name']"
        :description="$intern['position']"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('supervisor.logbook.index', ['intern' => $intern['id']])">Open Logbook</x-ui.button>
            <x-ui.button :href="route('supervisor.evaluations.create', $intern['id'])">Evaluate</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.card title="Personal & academic information">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-3.5 sm:grid-cols-2">
                    <x-ui.detail label="Full name">{{ $intern['full_name'] }}</x-ui.detail>
                    <x-ui.detail label="Matric no.">{{ $intern['matric_no'] }}</x-ui.detail>
                    <x-ui.detail label="Email" class="break-all">{{ $intern['email'] }}</x-ui.detail>
                    <x-ui.detail label="Phone">{{ $intern['phone'] }}</x-ui.detail>
                    <x-ui.detail label="Programme">{{ $intern['programme_name'] }}</x-ui.detail>
                    <x-ui.detail label="Faculty">{{ $intern['faculty_name'] }}</x-ui.detail>
                    <x-ui.detail label="Start date">{{ $intern['start_date'] }}</x-ui.detail>
                    <x-ui.detail label="End date">{{ $intern['end_date'] }}</x-ui.detail>
                </dl>

                <x-ui.progress
                    label="Internship progress"
                    :caption="'Week '.$intern['week'].' / '.$intern['weeks']"
                    :value="$intern['week']"
                    :max="$intern['weeks']"
                />
            </x-ui.card>

            <x-ui.card title="Resume & application documents">
                <ul class="flex flex-col">
                    @foreach ($intern['documents'] as $document)
                        <x-ui.list-item icon="file" tone="danger" :title="$document['name']" :text="$document['meta']">
                            <x-ui.button variant="secondary">Download</x-ui.button>
                        </x-ui.list-item>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card title="University supervisor">
                <ul class="flex flex-col">
                    <x-ui.list-item :initials="$intern['lecturer']['initials']" :title="$intern['lecturer']['name']" :text="$intern['lecturer']['role']" />
                </ul>
                <div class="flex flex-wrap gap-x-4 gap-y-2 text-small font-medium text-fg-secondary">
                    <a href="mailto:{{ $intern['lecturer']['email'] }}" class="inline-flex items-center gap-1.5 hover:text-primary">
                        <x-icon name="mail" class="size-4" /> {{ $intern['lecturer']['email'] }}
                    </a>
                    <a href="tel:{{ str_replace([' ', '-'], '', $intern['lecturer']['phone']) }}" class="inline-flex items-center gap-1.5 hover:text-primary">
                        <x-icon name="phone" class="size-4" /> {{ $intern['lecturer']['phone'] }}
                    </a>
                </div>
            </x-ui.card>

            <x-ui.card title="Logbook summary">
                <dl class="grid grid-cols-3 gap-4">
                    @foreach ($intern['logbook_summary'] as $label => $count)
                        <x-ui.detail :label="$label">{{ $count }}</x-ui.detail>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Evaluation">
                <x-ui.alert tone="warning">
                    Final evaluation opens 2 weeks before the end date ({{ $intern['evaluation_opens'] }}).
                </x-ui.alert>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
