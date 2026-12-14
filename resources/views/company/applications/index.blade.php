<x-layouts.portal portal="company" title="Student Applications">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Applications']"
        title="Student Applications"
        :description="$summary"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary">Export</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.tabs :tabs="$tabs" param="status" />

    <form method="GET" action="{{ route('company.applications.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <x-ui.search-input placeholder="Search student name or matric no.…" />
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="position" label="Position" :options="$positions" />
            <x-ui.filter-select name="programme" label="Programme" :options="$programmes" />
        </div>
    </form>

    @include('company.applications.partials.table')
</x-layouts.portal>
