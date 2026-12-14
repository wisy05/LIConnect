<article class="flex flex-col gap-4 rounded-lg border border-line bg-surface p-5">
    <div class="flex items-center gap-3.5">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-h3 font-semibold text-primary">{{ $company['initials'] }}</span>
        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <h3 class="text-h3 font-semibold text-fg">
                <a href="{{ route('student.companies.show', $company['id']) }}" class="hover:text-primary">{{ $company['name'] }}</a>
            </h3>
            <p class="text-small font-medium text-fg-secondary">{{ $company['industry'] }}</p>
        </div>
        <x-ui.status-badge :status="$company['status']" />
    </div>

    <div class="flex flex-wrap gap-x-4 gap-y-2 text-small font-medium text-fg-secondary">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="map-pin" class="size-4" />
            {{ $company['location'] }}
        </span>
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="briefcase" class="size-4" />
            {{ trans_choice(':count open position|:count open positions', $company['positions']) }}
        </span>
        @if ($company['allowance'])
            <span class="inline-flex items-center gap-1.5">
                <x-icon name="wallet" class="size-4" />
                {{ $company['allowance'] }}
            </span>
        @endif
    </div>

    <div class="flex items-center gap-3">
        <x-ui.button variant="secondary" :href="route('student.companies.show', $company['id'])">View Details</x-ui.button>
        <x-ui.button :href="route('student.companies.show', $company['id']).'#apply'">Apply</x-ui.button>
    </div>
</article>
