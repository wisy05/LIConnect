@props([
    'name',
    'label',
    'options' => [],
])

{{-- Compact filter dropdown used in list toolbars. $label is the "all" option. --}}
<div class="relative shrink-0">
    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
    <select
        id="filter-{{ $name }}"
        name="{{ $name }}"
        onchange="this.form.requestSubmit()"
        {{ $attributes->class('block appearance-none rounded-md border border-line bg-surface py-2.5 pr-9 pl-3.5 text-body text-fg focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none') }}
    >
        <option value="">{{ $label }}</option>
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}" @selected(request($name) === (string) $value)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-fg-secondary" />
</div>
