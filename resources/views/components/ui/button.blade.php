@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'icon' => null,
])

@php
    $classes = [
        'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md px-4 py-2.5 text-body font-semibold transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:pointer-events-none disabled:opacity-50',
        match ($variant) {
            'secondary' => 'border border-line-strong bg-surface text-fg hover:bg-subtle',
            'ghost' => 'text-primary hover:bg-primary-soft',
            'danger' => 'bg-danger text-white hover:bg-danger/90',
            'success' => 'bg-success text-white hover:bg-success/90',
            default => 'bg-primary text-white hover:bg-primary/90',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" class="size-4.5" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" class="size-4.5" />
        @endif
        {{ $slot }}
    </button>
@endif
