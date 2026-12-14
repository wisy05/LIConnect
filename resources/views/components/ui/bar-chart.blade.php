@props([
    'data' => [],
    'label' => 'Chart',
    'tone' => 'primary',
])

{{-- Simple vertical bar chart: $data is [category => value]. --}}
@php
    $max = max(1, ...array_values($data ?: [0]));
    $bar = $tone === 'accent' ? 'bg-accent' : 'bg-primary';
@endphp

<figure {{ $attributes->class('flex flex-col gap-2') }}>
    <div class="flex h-48 items-end gap-3" aria-hidden="true">
        @foreach ($data as $category => $value)
            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5">
                <span class="text-caption font-semibold text-fg-secondary">{{ $value }}</span>
                <span class="{{ $bar }} w-full rounded-t-sm" style="height: {{ round($value / $max * 100, 2) }}%"></span>
            </div>
        @endforeach
    </div>
    <div class="flex gap-3 border-t border-line pt-2" aria-hidden="true">
        @foreach ($data as $category => $value)
            <span class="min-w-0 flex-1 truncate text-center text-caption font-medium text-fg-secondary">{{ $category }}</span>
        @endforeach
    </div>

    <figcaption class="sr-only">
        {{ $label }}:
        @foreach ($data as $category => $value)
            {{ $category }} {{ $value }}@unless ($loop->last), @endunless
        @endforeach
    </figcaption>
</figure>
