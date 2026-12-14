@props([
    'headers' => [],
])

{{--
    $headers: list of column labels, or [label => width-class] pairs, e.g.
    ['Date' => 'w-30', 'Task summary' => '', 'Hours' => 'w-20'].
--}}
<div {{ $attributes->class('overflow-x-auto rounded-md border border-line') }}>
    <table class="data-table">
        <thead>
            <tr>
                @foreach ($headers as $label => $width)
                    @if (array_is_list($headers))
                        <th scope="col">{{ $width }}</th>
                    @else
                        <th scope="col" class="{{ $width }}">{{ $label }}</th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
