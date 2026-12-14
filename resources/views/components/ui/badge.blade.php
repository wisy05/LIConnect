@props([
    'status' => 'neutral',
])

{{--
    Status mapping (from the design system):
    success = Approved / Verified / Paid / Active
    warning = Pending / Under review
    danger  = Rejected / Returned
    info    = Submitted / In progress
    neutral = Draft / Closed
    brand   = Highlights / announcements
--}}
@php
    $tone = match ($status) {
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'brand' => 'bg-primary-soft text-primary',
        default => 'bg-neutral-soft text-neutral',
    };
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-small font-medium', $tone]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>
