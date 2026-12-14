@props([
    'portal',
])

@php($config = config("portals.{$portal}"))

<aside
    id="portal-sidebar"
    data-sidebar
    class="fixed inset-y-0 left-0 z-40 flex w-62 -translate-x-full flex-col gap-1 overflow-y-auto bg-sidebar px-4 py-6 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 data-open:translate-x-0"
>
    <a href="{{ route($config['menu'][0]['route']) }}" class="flex items-center gap-2.5 px-2 pb-5">
        <x-logo variant="dark" :size="45" />
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="text-h3 font-semibold text-white">{{ config('app.name') }}</span>
            <span class="text-small font-medium text-sidebar-fg">{{ $config['label'] }}</span>
        </span>
    </a>

    <p class="px-0 text-caption font-semibold text-sidebar-fg uppercase opacity-60">Menu</p>

    <nav class="flex flex-col gap-1" aria-label="{{ $config['label'] }}">
        @foreach ($config['menu'] as $item)
            <x-portal.nav-item
                :href="route($item['route'])"
                :icon="$item['icon']"
                :active="request()->routeIs(...(array) ($item['active'] ?? $item['route']))"
            >{{ $item['label'] }}</x-portal.nav-item>
        @endforeach
    </nav>

    <div class="flex-1"></div>

    @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-body text-sidebar-fg transition-colors hover:bg-sidebar-active/60 hover:text-white">
                <x-icon name="logout" class="size-4.5" />
                Log out
            </button>
        </form>
    @else
        <x-portal.nav-item :href="route('login')" icon="logout">Log out</x-portal.nav-item>
    @endauth
</aside>

{{-- Mobile backdrop --}}
<div data-sidebar-backdrop class="fixed inset-0 z-30 hidden bg-sidebar/50 lg:hidden"></div>
