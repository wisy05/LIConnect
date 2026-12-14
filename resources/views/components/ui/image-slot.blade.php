@props([
    'src',
    'alt',
    'icon' => 'users',
    'hint' => null,
])

{{--
    Photo slot from the design. Place the real photo at public/{{ $src }};
    until then the designer's gradient placeholder is shown.
--}}
<div {{ $attributes->class('relative overflow-hidden bg-linear-[125deg] from-[#dbe5ff] to-[#dbf7f5] to-[62.5%]') }}>
    @if (is_file(public_path($src)))
        <img src="{{ asset($src) }}" alt="{{ $alt }}" class="absolute inset-0 size-full object-cover">
    @else
        <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-6 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-surface text-primary">
                <x-icon :name="$icon" class="size-6.5" />
            </span>
            <p class="text-body font-semibold text-primary">{{ $alt }}</p>
            @if ($hint)
                <p class="text-small font-medium text-fg-secondary">{{ $hint }}</p>
            @endif
        </div>
    @endif
</div>
