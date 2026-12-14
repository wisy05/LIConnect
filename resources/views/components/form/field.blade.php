@props([
    'for' => null,
    'label' => null,
    'name' => null,
    'hint' => null,
])

{{-- Shared wrapper: label + control slot + hint + validation error. --}}
<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="text-body font-semibold text-fg">{{ $label }}</label>
    @endif

    {{ $slot }}

    @if ($name)
        @error($name)
            <p class="text-small font-medium text-danger">{{ $message }}</p>
        @else
            @if ($hint)
                <p class="text-small font-medium text-fg-muted">{{ $hint }}</p>
            @endif
        @enderror
    @elseif ($hint)
        <p class="text-small font-medium text-fg-muted">{{ $hint }}</p>
    @endif
</div>
