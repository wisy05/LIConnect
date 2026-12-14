@props([
    'status',
])

<x-ui.badge :status="\App\Support\Status::tone($status)" {{ $attributes }}>{{ $status }}</x-ui.badge>
