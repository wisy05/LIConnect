@props([
    'title' => null,
    'subtitle' => null,
])

<section {{ $attributes->class('flex flex-col gap-4 rounded-lg border border-line bg-surface p-5') }}>
    @if ($title || isset($actions))
        <header class="flex items-center gap-3">
            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                @if ($title)
                    <h2 class="text-h3 font-semibold text-fg">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-small font-medium text-fg-secondary">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </header>
    @endif

    {{ $slot }}
</section>
