@props([
    'name',
    'label' => null,
    'id' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'hint' => null,
])

{{-- $options: [value => label]. A default slot can be used instead for custom <option>s. --}}
@php
    $id ??= $name;
    $selected = (string) old($name, $value);
@endphp

<x-form.field :for="$id" :label="$label" :name="$name" :hint="$hint" {{ $attributes->only('class') }}>
    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            {{ $attributes->except('class')->class([
                'block w-full appearance-none rounded-md border bg-surface py-2.75 pr-10 pl-3.5 text-body text-fg',
                'focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none',
                $errors->has($name) ? 'border-danger' : 'border-line',
            ]) }}
        >
            @if ($placeholder)
                <option value="" disabled @selected($selected === '')>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                @if (is_array($optionLabel))
                    {{-- Grouped options: [group label => [value => label]] --}}
                    <optgroup label="{{ $optionValue }}">
                        @foreach ($optionLabel as $groupValue => $groupLabel)
                            <option value="{{ $groupValue }}" @selected($selected === (string) $groupValue)>{{ $groupLabel }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
                @endif
            @endforeach
            {{ $slot }}
        </select>
        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3.5 size-4.5 -translate-y-1/2 text-fg-secondary" />
    </div>
</x-form.field>
