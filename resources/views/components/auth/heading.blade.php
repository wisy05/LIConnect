@props([
    'title',
])

<div class="flex flex-col gap-5">
    <h1 class="text-h1 font-bold text-fg">{{ $title }}</h1>
    <p class="text-body text-fg-secondary">{{ $slot }}</p>
</div>
