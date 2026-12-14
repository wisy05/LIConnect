@props([
    'value' => 0,
    'max' => 100,
    'label' => null,
    'caption' => null,
    'tone' => 'primary',
])

@php
    $percent = $max > 0 ? min(100, max(0, round($value / $max * 100, 2))) : 0;
@endphp

<div {{ $attributes->class('flex flex-col gap-2') }}>
    @if ($label || $caption)
        <div class="flex items-start gap-2">
            <p class="min-w-0 flex-1 text-small font-medium text-fg-secondary">{{ $label }}</p>
            <p class="shrink-0 text-body font-semibold text-fg">{{ $caption }}</p>
        </div>
    @endif
    <div class="h-2 overflow-hidden rounded-full bg-subtle" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}">
        <div @class([
            'h-full rounded-full',
            match ($tone) {
                'accent' => 'bg-accent',
                'success' => 'bg-success',
                'danger' => 'bg-danger',
                'warning' => 'bg-warning',
                default => 'bg-primary',
            },
        ]) style="width: {{ $percent }}%"></div>
    </div>
</div>
