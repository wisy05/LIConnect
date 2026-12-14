@props([
    'icon',
    'title',
    'text' => null,
    'time' => null,
    'tone' => 'primary',
])

@php
    $iconTone = match ($tone) {
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'accent' => 'bg-accent-soft text-accent',
        default => 'bg-primary-soft text-primary',
    };
@endphp

<li {{ $attributes->class('flex items-center gap-3 border-b border-line py-3 last:border-b-0') }}>
    <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md', $iconTone])>
        <x-icon :name="$icon" class="size-4.5" />
    </span>
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <p class="text-body font-semibold text-fg">{{ $title }}</p>
        @if ($text)
            <p class="text-small font-medium text-fg-secondary">{{ $text }}</p>
        @endif
    </div>
    @if ($time)
        <span class="shrink-0 text-small font-medium text-fg-muted">{{ $time }}</span>
    @endif
</li>
