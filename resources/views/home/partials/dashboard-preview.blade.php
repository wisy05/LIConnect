{{--
    Static 1440px-wide render of the student dashboard, scaled to fit the hero card
    (380 / 1440 ≈ 0.2639). Reuses the real dashboard partial so it never drifts.
--}}
<div class="flex w-[1440px] origin-top-left scale-[0.2639] bg-canvas">
    <div class="flex w-62 shrink-0 flex-col gap-1 self-stretch bg-sidebar px-4 py-6">
        <div class="flex items-center gap-2.5 px-2 pb-5">
            <x-logo variant="dark" :size="45" />
            <span class="flex flex-col">
                <span class="text-h3 font-semibold text-white">{{ config('app.name') }}</span>
                <span class="text-small font-medium text-sidebar-fg">{{ config('portals.student.label') }}</span>
            </span>
        </div>
        <p class="text-caption font-semibold text-sidebar-fg uppercase opacity-60">Menu</p>
        @foreach (config('portals.student.menu') as $item)
            <x-portal.nav-item href="#" :icon="$item['icon']" :active="$loop->first" tabindex="-1">{{ $item['label'] }}</x-portal.nav-item>
        @endforeach
    </div>

    <div class="flex min-w-0 flex-1 flex-col">
        <div class="flex items-center gap-4 border-b border-line bg-surface px-8 py-3.5">
            <div class="flex w-90 items-center gap-2.5 rounded-md bg-subtle px-3.5 py-2.25">
                <x-icon name="search" class="size-4 text-fg-secondary" />
                <span class="text-body text-fg-muted">Search…</span>
            </div>
            <div class="flex-1"></div>
            <span class="flex size-9.5 items-center justify-center rounded-full bg-subtle text-fg-secondary"><x-icon name="bell" class="size-4.5" /></span>
            <x-ui.avatar initials="MH" />
            <span class="flex flex-col">
                <span class="text-body font-semibold text-fg">Haziq Darwisy</span>
                <span class="text-small font-medium text-fg-secondary">Student · BITS</span>
            </span>
        </div>

        <div class="flex flex-col gap-6 p-8">
            <x-ui.page-header
                :breadcrumbs="['Student Portal', 'Dashboard']"
                title="Welcome back, Haziq 👋"
                description="Here is your industrial training (LI) overview for Session 2026/2027."
            >
                <x-slot:actions>
                    <x-ui.button tabindex="-1">Find Companies</x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>

            {{-- Force desktop grid regardless of the visitor's viewport. --}}
            <div class="flex flex-col gap-6 [&>.grid:first-child]:grid-cols-4 [&>.grid:last-child]:grid-cols-[minmax(0,1fr)_420px]">
                @include('student.dashboard.partials.overview')
            </div>
        </div>
    </div>
</div>
