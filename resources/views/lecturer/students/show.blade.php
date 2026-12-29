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
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('lecturer.students.logbook', $student['id'])">View all entries</x-ui.button>
                </x-slot:actions>

                @foreach (['Verified' => 'success', 'Pending' => 'warning', 'Returned' => 'danger'] as $label => $tone)
                    <x-ui.progress
                        :label="$label"
                        :caption="$student['logbook_status'][$label]"
                        :value="$student['logbook_status'][$label]"
                        :max="$student['logbook_status']['total']"
                        :tone="$tone"
                    />
                @endforeach

                <div class="flex flex-col gap-1 border-t border-line pt-4">
                    <p class="text-small font-semibold text-fg-secondary">Latest supervisor updates</p>
                    @if ($student['logbook_updates'] === [])
                        <p class="text-small text-fg-muted">The company supervisor has not reviewed any entries yet.</p>
                    @else
                        <ul class="flex flex-col">
                            @foreach ($student['logbook_updates'] as $update)
                                <x-ui.activity-item
                                    :icon="$update['icon']"
                                    :tone="$update['tone']"
                                    :title="$update['title']"
                                    :text="$update['text']"
                                    :href="route('lecturer.students.logbook', ['student' => $student['id'], 'entry' => $update['id']])"
                                />
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Company evaluation">
                @if ($evaluation = $student['evaluation'])
                    <x-slot:actions>
                        <x-ui.badge :status="$evaluation['tone']">Grade {{ $evaluation['grade'] }}</x-ui.badge>
                    </x-slot:actions>

                    <div class="flex flex-col gap-5">
                        <div class="flex items-end justify-between gap-4">
                            <p class="text-fg">
                                <span class="text-display font-extrabold text-primary">{{ $evaluation['score'] }}</span>
                                <span class="text-body font-medium text-fg-secondary">/ {{ $evaluation['max'] }}</span>
                            </p>
                            <p class="text-right text-small text-fg-secondary">
                                {{ $evaluation['evaluated_by'] }}<br>{{ $evaluation['submitted'] }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-3">
                            @foreach ($evaluation['criteria'] as $criterion)
                                <x-ui.progress
                                    :label="$criterion['label']"
                                    :caption="($criterion['rating'] ?? '–').' / '.$evaluation['max_rating']"
                                    :value="$criterion['rating'] ?? 0"
                                    :max="$evaluation['max_rating']"
                                    :tone="$evaluation['tone']"
                                />
                            @endforeach
                        </div>

                        <dl class="flex flex-col gap-4 border-t border-line pt-4">
                            <x-ui.detail label="Job offer">{{ $evaluation['job_offer'] }}</x-ui.detail>
                            <x-ui.detail label="Strengths"><span class="whitespace-pre-line font-normal">{{ $evaluation['strengths'] }}</span></x-ui.detail>
                            <x-ui.detail label="Areas to improve"><span class="whitespace-pre-line font-normal">{{ $evaluation['improvements'] }}</span></x-ui.detail>
                        </dl>
                    </div>
                @else
                    <x-ui.alert tone="info" icon="alert">
                        {{ $student['evaluation_pending'] }}
                    </x-ui.alert>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
