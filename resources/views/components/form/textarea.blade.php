@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
    'hint' => null,
])

@php($id ??= $name)

<x-form.field :for="$id" :label="$label" :name="$name" :hint="$hint" {{ $attributes->only('class') }}>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        {{ $attributes->except('class')->class([
            'block min-h-24 w-full rounded-md border bg-surface px-3.5 py-2.75 text-body text-fg placeholder:text-fg-muted',
            'focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none',
            $errors->has($name) ? 'border-danger' : 'border-line',
        ]) }}
    >{{ old($name, $value) }}</textarea>
</x-form.field>
