@props([
    'eyebrow',
    'title',
])

<div {{ $attributes->class('flex w-full max-w-190 flex-col items-center gap-2.5 text-center') }}>
    <p class="text-caption font-semibold text-primary uppercase">{{ $eyebrow }}</p>
    <h2 class="text-display font-extrabold text-fg">{{ $title }}</h2>
    @if ($slot->isNotEmpty())
        <p class="text-body text-fg-secondary">{{ $slot }}</p>
    @endif
</div>
