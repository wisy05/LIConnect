@props([
    'icon',
    'label',
    'value',
    'hint' => null,
    'tone' => 'primary',
    'href' => null,
    'action' => null,
])

{{-- $href + $action: optional button under the value, e.g. "View list". --}}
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

<div {{ $attributes->class('flex flex-col gap-4 rounded-lg border border-line bg-surface p-5') }}>
    <div class="flex items-center gap-3.5">
        <div @class(['flex size-11 shrink-0 items-center justify-center rounded-md', $iconTone])>
            <x-icon :name="$icon" class="size-6" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <p class="text-small font-medium text-fg-secondary">{{ $label }}</p>
            <p class="truncate text-h1 font-bold text-fg">{{ $value }}</p>
            @if ($hint)
                <p class="text-small font-medium text-fg-muted">{{ $hint }}</p>
            @endif
        </div>
    </div>

    @if ($href && $action)
        <x-ui.button variant="secondary" :href="$href" class="self-start">{{ $action }}</x-ui.button>
    @endif
</div>
