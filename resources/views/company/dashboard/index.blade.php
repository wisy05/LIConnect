<x-layouts.portal portal="company" title="Dashboard">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Dashboard']"
        :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening')).', '.$greeting"
        description="Overview of your internship intake for Session 2026/2027."
    >
        <x-slot:actions>
            <x-ui.button :href="route('company.positions.create')">Post Position</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <x-ui.card title="Latest applications" subtitle="Review and decide on student applications">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('company.applications.index')">View all</x-ui.button>
            </x-slot:actions>

            @include('company.applications.partials.table', ['applications' => $applications, 'compact' => true])
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Interns by branch">
                @foreach ($branches as $branch)
                    <x-ui.progress
                        :label="$branch['label']"
                        :caption="trans_choice(':count intern|:count interns', $branch['count'])"
                        :value="$branch['count']"
                        :max="collect($branches)->sum('count')"
                        :tone="$branch['tone']"
                    />
                @endforeach
            </x-ui.card>

            <x-ui.card title="Action needed">
                <ul class="flex flex-col">
                    @foreach ($actions as $action)
                        <x-ui.list-item :icon="$action['icon']" :tone="$action['tone']" :title="$action['title']" :text="$action['text']" />
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
