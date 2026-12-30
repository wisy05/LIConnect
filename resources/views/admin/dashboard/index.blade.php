<x-layouts.portal portal="admin" title="Dashboard">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Dashboard']"
        title="LI Coordination Overview"
        :description="'Session '.$session.' · Universiti Teknikal Malaysia Melaka'"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.reports.index')">Generate Report</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach ($lists as $card)
            <x-ui.stat-card
                :icon="$card['icon']"
                :label="$card['label']"
                :value="$card['value']"
                :hint="$card['hint']"
                :href="$card['href']"
                :action="$card['action']"
            />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.card title="Placements by state" subtitle="Where students are doing their LI">
                <x-ui.bar-chart :data="$placementsByState" label="Placements by state" />
            </x-ui.card>

            <x-ui.card title="Recent activity">
                <ul class="flex flex-col">
                    @foreach ($activity as $item)
                        <x-ui.activity-item :icon="$item['icon']" :tone="$item['tone']" :title="$item['title']" :text="$item['text']" :time="$item['time']" />
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Needs your approval">
                <ul class="flex flex-col">
                    @foreach ($approvals as $approval)
                        <x-ui.list-item
                            :icon="$approval['icon']"
                            :title="$approval['title']"
                            :text="$approval['text']"
                            :href="route($approval['route'], $approval['params'] ?? [])"
                        >
                            <x-ui.badge :status="$approval['tone']">{{ $approval['count'] }}</x-ui.badge>
                        </x-ui.list-item>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="LI status">
                @foreach ($status as $row)
                    <x-ui.progress
                        :label="$row['label']"
                        :caption="$row['value'].' / '.$totalStudents"
                        :value="$row['value']"
                        :max="$totalStudents"
                        :tone="$row['tone']"
                    />
                @endforeach
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
