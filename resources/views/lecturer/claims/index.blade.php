@php
    use App\Support\ClaimPolicy;
@endphp

<x-layouts.portal portal="lecturer" title="Expense Claims">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Expense Claims']"
        title="Expense Claims"
        description="Track the approval and payment status of your claims."
    >
        <x-slot:actions>
            <x-ui.button :href="route('lecturer.claims.create')">New Claim</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-ui.table :headers="['Claim' => 'w-24', 'Visit' => '', 'Amount' => 'w-26', 'Status' => 'w-38', 'Expected payment' => 'w-28', 'Paid on' => 'w-24']" class="min-w-0">
            @foreach ($claims as $row)
                <tr @class(['[&>td]:bg-primary-soft/50' => $row['id'] === ($claim['id'] ?? null)])>
                    <td class="font-semibold whitespace-nowrap">
                        <a href="{{ route('lecturer.claims.index', ['claim' => $row['id']]) }}" class="hover:text-primary">{{ $row['code'] }}</a>
                    </td>
                    <td>
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $row['student'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $row['visit'] }}</span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">{{ ClaimPolicy::format($row['amount']) }}</td>
                    <td><x-ui.status-badge :status="$row['status']" /></td>
                    <td>{{ $row['expected'] ?? '—' }}</td>
                    <td>{{ $row['paid_on'] ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>

        @if ($claim)
        <x-ui.card :title="$claim['code']" :subtitle="$claim['subtitle']">
            <x-slot:actions>
                <x-ui.status-badge :status="$claim['status']" />
            </x-slot:actions>

            <dl class="grid grid-cols-2 gap-4">
                <x-ui.detail label="Claim amount">{{ ClaimPolicy::format($claim['amount']) }}</x-ui.detail>
                <x-ui.detail label="Submitted">{{ $claim['submitted'] }}</x-ui.detail>
                <x-ui.detail label="Approved by">{{ $claim['approved_by'] }}</x-ui.detail>
                <x-ui.detail label="Expected payment">{{ $claim['expected'] ?? '—' }}</x-ui.detail>
            </dl>

            <x-ui.timeline :items="$claim['timeline']" />

            <x-ui.alert tone="info" icon="alert">
                LIConnect records the payment status only. Payment is processed by the university bursary.
            </x-ui.alert>
        </x-ui.card>
        @else
            <x-ui.alert tone="info" icon="alert">No claims yet. Claims for completed physical visits will appear here.</x-ui.alert>
        @endif
    </div>
</x-layouts.portal>
