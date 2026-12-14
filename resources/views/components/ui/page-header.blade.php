@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->class('flex flex-col gap-4 sm:flex-row sm:items-center') }}>
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        @if ($breadcrumbs)
            <nav aria-label="Breadcrumb" class="text-small font-medium text-fg-muted">
                {{ implode('  /  ', $breadcrumbs) }}
            </nav>
        @endif
        <h1 class="text-h1 font-bold text-fg">{{ $title }}</h1>
        @if ($description)
            <p class="text-body text-fg-secondary">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
