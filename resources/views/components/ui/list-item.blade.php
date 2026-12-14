@props([
    'title',
    'text' => null,
    'icon' => null,
    'initials' => null,
    'tone' => 'primary',
    'href' => null,
    'active' => false,
])

{{--
    Row used in card lists: leading icon box or avatar, title + text, and an
    optional trailing slot (badge, time, button…).
--}}
@php
    $iconTone = match ($tone) {
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'accent' => 'bg-accent-soft text-accent',
        default => 'bg-primary-soft text-primary',
    };
@endphp

<li {{ $attributes->class(['flex items-center gap-3 border-b border-line py-3 last:border-b-0', 'relative' => $href, '-mx-2 rounded-md bg-primary-soft/60 px-2' => $active]) }}>
    @if ($initials)
        <x-ui.avatar :initials="$initials" />
    @elseif ($icon)
        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-md', $iconTone])>
            <x-icon :name="$icon" class="size-4.5" />
        </span>
    @endif

    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        @if ($href)
            <a href="{{ $href }}" @if ($active) aria-current="true" @endif class="text-body font-semibold text-fg [overflow-wrap:anywhere] after:absolute after:inset-0 hover:text-primary">{{ $title }}</a>
        @else
            <p class="text-body font-semibold text-fg [overflow-wrap:anywhere]">{{ $title }}</p>
        @endif
        @if ($text)
            <p class="text-small font-medium text-fg-secondary [overflow-wrap:anywhere]">{{ $text }}</p>
        @endif
    </div>

    {{ $slot }}
</li>
