@props([
    'name',
    'label' => null,
    'id' => null,
    'placeholder' => 'Drag & drop or browse (PDF, max 5MB)',
    'hint' => null,
])

@php
    $dotName = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id ??= str_replace('.', '-', $dotName);
@endphp

<x-form.field :label="$label" :name="$dotName" :hint="$hint" {{ $attributes->only('class') }}>
    <label
        for="{{ $id }}"
        @class([
            'flex cursor-pointer items-center justify-center gap-2.5 rounded-md border border-dashed bg-subtle px-3.5 py-4.5 text-body text-fg-muted transition-colors',
            'hover:border-primary hover:text-primary focus-within:border-primary',
            $errors->has($dotName) ? 'border-danger' : 'border-line-strong',
        ])
    >
        <x-icon name="upload" class="size-6" />
        <span data-file-label>{{ $placeholder }}</span>
        <input id="{{ $id }}" name="{{ $name }}" type="file" class="sr-only" {{ $attributes->except('class') }}>
    </label>
</x-form.field>
