@props([
    'tone' => 'info',
    'icon' => null,
    'title' => null,
])

@php
    [$surface, $iconColor, $defaultIcon] = match ($tone) {
        'success' => ['bg-success-soft', 'text-success', 'check-circle'],
        'warning' => ['bg-warning-soft', 'text-warning', 'alert'],
        'danger' => ['bg-danger-soft', 'text-danger', 'alert'],
        'brand' => ['bg-primary-soft', 'text-primary', 'alert'],
        default => ['bg-info-soft', 'text-info', 'alert'],
    };
@endphp

<div
    {{ $attributes->class(['flex gap-2.5 rounded-md', $surface, $title ? 'items-start gap-3 px-4 py-3' : 'items-center px-3.5 py-3']) }}
    role="{{ in_array($tone, ['danger', 'warning']) ? 'alert' : 'status' }}"
>
    <x-icon :name="$icon ?? $defaultIcon" :class="($title ? 'size-5 ' : 'size-4.5 ').$iconColor" />
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        @if ($title)
            <p @class(['text-body font-semibold', $iconColor])>{{ $title }}</p>
        @endif
        <div class="text-small font-medium text-fg">{{ $slot }}</div>
    </div>
</div>
