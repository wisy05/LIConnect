@props([
    'label',
])

<div {{ $attributes->class('flex min-w-0 flex-col gap-0.5') }}>
    <dt class="text-small font-medium text-fg-secondary">{{ $label }}</dt>
    <dd class="text-body font-semibold text-fg">{{ $slot }}</dd>
</div>
