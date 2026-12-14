@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => null,
    'icon' => null,
    'hint' => null,
])

@php
    $id ??= str_replace(['[', ']'], ['-', ''], $name);
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
@endphp

<x-form.field :for="$id" :label="$label" :name="$dotName" :hint="$hint" {{ $attributes->only('class') }}>
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute top-1/2 left-3.5 z-10 size-4.5 -translate-y-1/2 text-fg-secondary" />
        @endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @unless ($type === 'password') value="{{ old($dotName, $value) }}" @endunless
            {{ $attributes->except('class')->class([
                'block w-full rounded-md border bg-surface py-2.75 pr-3.5 text-body text-fg placeholder:text-fg-muted',
                'focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none disabled:bg-subtle',
                $icon ? 'pl-10.5' : 'pl-3.5',
                $errors->has($dotName) ? 'border-danger' : 'border-line',
            ]) }}
        >
    </div>
</x-form.field>
