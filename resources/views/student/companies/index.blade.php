<x-layouts.portal portal="student" title="Find Companies">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Find Companies']"
        title="Find Companies"
        description="Browse companies registered with UTeM and their open internship positions."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('student.companies.request.create')">Request New Company</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('student.companies.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search by company name, position or skill…" />
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="industry" label="Industry" :options="$filters['industry']" />
            <x-ui.filter-select name="state" label="State" :options="$filters['state']" />
            <x-ui.filter-select name="allowance" label="Allowance" :options="$filters['allowance']" />
        </div>
    </form>

    <x-ui.alert tone="brand" title="Can’t find the company you want?">
        Submit a “<a href="{{ route('student.companies.request.create') }}" class="underline-offset-2 hover:underline">Request New Company</a>” form. The administrator will verify and add it to the list before you can apply.
    </x-ui.alert>

    <p class="text-small font-medium text-fg-secondary">Showing {{ trans_choice(':count registered company|:count registered companies', $total) }}</p>

    @if ($companies === [])
        <x-ui.alert tone="info" icon="alert" title="No companies match your search">
            Try another keyword or remove some filters.
            <a href="{{ route('student.companies.index') }}" class="font-semibold text-primary hover:underline">Clear all filters</a>
        </x-ui.alert>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($companies as $company)
                @include('student.companies.partials.card', ['company' => $company])
            @endforeach
        </div>
    @endif
</x-layouts.portal>
