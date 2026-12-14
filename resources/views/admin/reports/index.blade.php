<x-layouts.portal portal="admin" title="Reports & Statistics">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Reports']"
        title="Reports & Statistics"
        description="Generate reports for faculty meetings and audits."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="download" :href="route('admin.reports.export', request()->query())">Export Excel</x-ui.button>
            <x-ui.button data-print>Export PDF</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="flex min-w-0 flex-1 items-center gap-2.5 rounded-md border border-line bg-surface px-3.5 py-2.75 text-body text-fg">
            <x-icon name="chart" class="size-4.5 text-fg-secondary" />
            Report: Placement summary
        </div>
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="session" label="Session 2026/2027" :options="$sessions" />
            <x-ui.filter-select name="programme" label="All programmes" :options="$programmeOptions" />
            <x-ui.filter-select name="state" label="All states" :options="$states" />
        </div>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-ui.card title="Applications by month">
            <x-ui.bar-chart :data="$applicationsByMonth" label="Applications by month" />
        </x-ui.card>
        <x-ui.card title="Claims by month (RM)">
            <x-ui.bar-chart :data="$claimsByMonth" label="Claims by month in RM" tone="accent" />
        </x-ui.card>
    </div>

    <x-ui.card title="Placement summary by programme">
        <x-ui.table :headers="array_values($columns)">
            @foreach ($programmes as $row)
                <tr>
                    @foreach (array_keys($columns) as $key)
                        <td>{{ $row[$key] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
</x-layouts.portal>
