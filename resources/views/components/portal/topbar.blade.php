@props([
    'portal',
])

@php
    $user = auth()->user();
    $programme = $user->student?->programme;
    $profile = [
        'name' => $user->displayName(),
        'initials' => $user->initials(),
        'role' => $user->role->label().($programme ? ' · '.$programme : ''),
    ];
    $search = config("portals.{$portal}.search");
    $unread = $user->appNotifications()->where('is_read', false)->count();
    $notificationsUrl = $portal === 'supervisor' ? route('supervisor.notifications.index') : route('notifications.index');
@endphp

<header class="sticky top-0 z-20 flex items-center gap-4 border-b border-line bg-surface px-4 py-3.5 sm:px-8">
    <button type="button" data-sidebar-toggle aria-controls="portal-sidebar" aria-label="Open menu" class="flex size-9.5 items-center justify-center rounded-md text-fg-secondary hover:bg-subtle lg:hidden">
        {{-- Mobile-only control; not part of the desktop Figma frames. --}}
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <form role="search" method="GET" action="{{ $search ? route($search['route']) : url()->current() }}" class="hidden w-full max-w-90 items-center gap-2.5 rounded-md bg-subtle px-3.5 py-2.25 md:flex">
        <x-icon name="search" class="size-4 text-fg-secondary" />
        <label for="portal-search" class="sr-only">Search</label>
        <input id="portal-search" type="search" name="q" value="{{ request()->routeIs($search['route'] ?? '') ? request('q') : '' }}" placeholder="{{ $search['placeholder'] ?? 'Search…' }}" class="w-full bg-transparent text-body text-fg placeholder:text-fg-muted focus:outline-none">
    </form>

    <div class="flex-1"></div>

    <a href="{{ $notificationsUrl }}" aria-label="Notifications{{ $unread > 0 ? ' ('.$unread.' unread)' : '' }}" class="relative flex size-9.5 shrink-0 items-center justify-center rounded-full bg-subtle text-fg-secondary hover:text-fg">
        <x-icon name="bell" class="size-4.5" />
        @if ($unread > 0)
            <span class="absolute -top-1 -right-1 flex min-w-4.5 items-center justify-center rounded-full bg-danger px-1 text-caption font-semibold text-white">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </a>

    <div class="flex items-center gap-2.5">
        <x-ui.avatar :initials="$profile['initials']" />
        <div class="hidden flex-col sm:flex">
            <span class="text-body font-semibold whitespace-nowrap text-fg">{{ $profile['name'] }}</span>
            <span class="text-small font-medium whitespace-nowrap text-fg-secondary">{{ $profile['role'] }}</span>
        </div>
    </div>
</header>
