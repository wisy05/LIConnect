@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => [],
    'placeholder' => 'Select…',
    'hint' => null,
])

{{--
    Dropdown that looks like <x-form.select> but holds checkboxes, submitted as
    {{ $name }}[]. Works without JavaScript; app.js only updates the summary text.
--}}
@php
    $selected = array_map('strval', (array) old($name, $value));
    $summary = collect($options)->only($selected)->implode(', ');
@endphp

<x-form.field :label="$label" :name="$name" :hint="$hint" {{ $attributes->only('class') }}>
    <details class="group relative" data-multi-select>
        <summary
            @class([
                'flex cursor-pointer list-none items-center gap-2.5 rounded-md border bg-surface px-3.5 py-2.75 text-body',
                'group-open:border-primary group-open:ring-3 group-open:ring-primary/15 [&::-webkit-details-marker]:hidden',
                $errors->has($name) ? 'border-danger' : 'border-line',
            ])
        >
            <span data-multi-select-summary data-placeholder="{{ $placeholder }}" @class(['min-w-0 flex-1 truncate', $summary ? 'text-fg' : 'text-fg-muted'])>{{ $summary ?: $placeholder }}</span>
            <x-icon name="chevron-down" class="size-4.5 text-fg-secondary transition-transform group-open:rotate-180" />
        </summary>

        <div class="absolute inset-x-0 top-full z-10 mt-1 flex max-h-60 flex-col overflow-y-auto rounded-md border border-line bg-surface p-1.5 shadow-card">
            @foreach ($options as $optionValue => $optionLabel)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-body text-fg hover:bg-subtle">
                    <input
                        type="checkbox"
                        name="{{ $name }}[]"
                        value="{{ $optionValue }}"
                        data-label="{{ $optionLabel }}"
                        @checked(in_array((string) $optionValue, $selected, true))
                        class="size-4 rounded border-line-strong accent-primary"
                    >
                    {{ $optionLabel }}
                </label>
            @endforeach
        </div>
    </details>
</x-form.field>
