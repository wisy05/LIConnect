@props([
    'icon',
    'title',
    'text' => null,
    'time' => null,
    'tone' => 'primary',
    'href' => null,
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
    $tag = $href ? 'a' : 'div';
@endphp

<li {{ $attributes->class('border-b border-line last:border-b-0') }}>
    <{{ $tag }} @if ($href) href="{{ $href }}" @endif @class(['flex items-center gap-3 py-3', 'group -mx-2 rounded-md px-2 hover:bg-subtle' => $href])>
        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md', $iconTone])>
            <x-icon :name="$icon" class="size-4.5" />
        </span>
        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <p @class(['text-body font-semibold text-fg', 'group-hover:text-primary' => $href])>{{ $title }}</p>
            @if ($text)
                <p class="text-small font-medium text-fg-secondary">{{ $text }}</p>
            @endif
        </div>
        @if ($time)
            <span class="shrink-0 text-small font-medium text-fg-muted">{{ $time }}</span>
        @endif
    </{{ $tag }}>
</li>
