@props([
    'initials',
    'size' => 'md',
])

<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full bg-accent-soft font-medium text-accent',
    match ($size) {
        'sm' => 'size-8 text-caption',
        'lg' => 'size-12 text-body',
        'xl' => 'size-18 text-body',
        default => 'size-9 text-small',
    },
]) }}>{{ $initials }}</span>
