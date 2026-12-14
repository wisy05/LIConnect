@props([
    'name' => 'q',
    'placeholder' => 'Search…',
])

<div {{ $attributes->class('relative min-w-0 flex-1') }}>
    <label for="search-{{ $name }}" class="sr-only">{{ $placeholder }}</label>
    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-fg-secondary" />
    <input
        id="search-{{ $name }}"
        type="search"
        name="{{ $name }}"
        value="{{ request($name) }}"
        placeholder="{{ $placeholder }}"
        class="block w-full rounded-md border border-line bg-surface py-2.5 pr-3.5 pl-10.5 text-body text-fg placeholder:text-fg-muted focus:border-primary focus:ring-3 focus:ring-primary/15 focus:outline-none"
    >
</div>
