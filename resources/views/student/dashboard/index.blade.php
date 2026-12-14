<x-layouts.portal portal="student" title="Dashboard">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Dashboard']"
        :title="'Welcome back, '.$greetingName.' 👋'"
        description="Here is your industrial training (LI) overview for Session 2026/2027."
    >
        <x-slot:actions>
            <x-ui.button :href="route('student.companies.index')">Find Companies</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @include('student.dashboard.partials.overview')
</x-layouts.portal>
