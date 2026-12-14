@props([
    'items' => [],
])

{{-- $items: list of ['title', 'text', 'state' => done|current|upcoming, 'meta' => optional right-aligned text] --}}
<ol {{ $attributes->class('flex flex-col') }}>
    @foreach ($items as $item)
        @php($state = $item['state'] ?? 'upcoming')
        <li class="flex gap-3.5">
            <div class="flex flex-col items-center gap-1 pt-1">
                <span @class([
                    'size-3 shrink-0 rounded-full',
                    'bg-success' => $state === 'done',
                    'bg-primary' => $state === 'current',
                    'bg-danger' => $state === 'rejected',
                    'bg-line-strong' => $state === 'upcoming',
                ])></span>
                @unless ($loop->last)
                    <span class="w-0.5 flex-1 bg-line"></span>
                @endunless
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-0.5 pb-5">
                <div class="flex items-start gap-2">
                    <p @class(['min-w-0 flex-1 text-body font-semibold', $state === 'upcoming' ? 'text-fg-secondary' : 'text-fg'])>{{ $item['title'] }}</p>
                    @if (! empty($item['meta']))
                        <span class="shrink-0 text-small font-medium text-fg-muted">{{ $item['meta'] }}</span>
                    @endif
                </div>
                @if (! empty($item['text']))
                    <p class="text-small font-medium text-fg-secondary">{{ $item['text'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
