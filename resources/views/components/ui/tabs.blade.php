@props([
    'tabs' => [],
    'param' => 'tab',
    'default' => null,
    'links' => [],
])

{{--
    Link-based tabs driven by a query-string parameter.
    $tabs: [value => label]; $default (or the first key) is the default tab.
    $links: optional [value => url] for tabs that point to another page.
--}}
@php
    $default ??= array_key_first($tabs);
    $current = request($param, $default);
@endphp

<nav {{ $attributes->class('flex gap-6 overflow-x-auto border-b border-line') }} aria-label="Tabs">
    @foreach ($tabs as $value => $label)
        @php($isActive = (string) $current === (string) $value)
        <a
            href="{{ $links[$value] ?? request()->fullUrlWithQuery([$param => (string) $value === (string) $default ? null : $value]) }}"
            @if ($isActive) aria-current="page" @endif
            @class([
                '-mb-px border-b-2 px-0.5 py-2.5 text-body whitespace-nowrap transition-colors',
                $isActive ? 'border-primary font-semibold text-primary' : 'border-transparent text-fg-secondary hover:text-fg',
            ])
        >{{ $label }}</a>
    @endforeach
</nav>
