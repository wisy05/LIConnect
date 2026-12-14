@props([
    'href',
    'icon',
    'active' => false,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'flex items-center gap-3 rounded-md px-3 py-2.5 text-body transition-colors',
        $active ? 'bg-sidebar-active font-semibold text-white' : 'font-normal text-sidebar-fg hover:bg-sidebar-active/60 hover:text-white',
    ]) }}
>
    <x-icon :name="$icon" class="size-4.5" />
    <span class="truncate">{{ $slot }}</span>
</a>
