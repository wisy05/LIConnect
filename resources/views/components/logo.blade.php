@props([
    'variant' => 'light',
    'size' => 40,
])

{{-- LIConnect "Cap & Case" mark. Use variant="dark" on navy backgrounds. --}}
<img
    src="{{ asset($variant === 'dark' ? 'images/logo-icon-dark.svg' : 'images/logo-icon-light.svg') }}"
    alt="{{ config('app.name') }}"
    width="{{ $size }}"
    height="{{ $size }}"
    {{ $attributes->class('shrink-0') }}
>
