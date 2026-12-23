@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
    'back' => null,
    'backLabel' => 'Back',
])

<div {{ $attributes->class('flex flex-col gap-4 sm:flex-row sm:items-center') }}>
    <div class="flex min-w-0 flex-1 items-center gap-4">
        @if ($back)
            <a
                href="{{ $back }}"
                class="group flex size-11 shrink-0 items-center justify-center rounded-full border border-line-strong bg-surface text-fg-secondary transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                title="{{ $backLabel }}"
                aria-label="{{ $backLabel }}"
            >
                <x-icon name="chevron-left" class="size-5 transition-transform group-hover:-translate-x-0.5" />
            </a>
        @endif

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
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
