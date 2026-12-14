@props([
    'steps' => [],
])

{{-- $steps: list of ['label', 'caption', 'state' => done|current|upcoming] --}}
<ol {{ $attributes->class('flex items-start overflow-x-auto') }}>
    @foreach ($steps as $step)
        <li class="flex min-w-30 flex-1 flex-col gap-2 pr-3">
            <div class="flex items-center gap-2">
                @switch($step['state'])
                    @case('done')
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-success text-white">
                            <x-icon name="check" class="size-4" />
                        </span>
                        @break
                    @case('current')
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-body font-semibold text-white" aria-current="step">{{ $loop->iteration }}</span>
                        @break
                    @default
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-line-strong bg-subtle text-body font-semibold text-fg-secondary">{{ $loop->iteration }}</span>
                @endswitch

                @unless ($loop->last)
                    <span @class(['h-0.5 flex-1', $step['state'] === 'done' ? 'bg-success' : 'bg-line-strong'])></span>
                @endunless
            </div>
            <p @class(['text-body font-semibold', $step['state'] === 'upcoming' ? 'text-fg-secondary' : 'text-fg'])>{{ $step['label'] }}</p>
            <p class="text-small font-medium text-fg-muted">{{ $step['caption'] }}</p>
        </li>
    @endforeach
</ol>
