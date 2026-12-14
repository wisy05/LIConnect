@php
    $home = auth()->user()?->role?->portal();
@endphp

<x-layouts.base title="Not available" class="bg-canvas">
    <main class="flex min-h-screen items-center justify-center p-4">
        <div class="flex w-full max-w-lg flex-col gap-4 rounded-lg border border-line bg-surface p-8 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-warning-soft text-warning">
                <x-icon name="alert" class="size-6" />
            </span>
            <h1 class="text-h2 font-bold text-fg">This page is not available</h1>
            <p class="text-body text-fg-secondary">
                {{ $exception->getMessage() ?: 'You do not have access to this page.' }}
            </p>
            <div class="flex justify-center gap-3">
                <x-ui.button variant="secondary" href="{{ url()->previous() }}">Go back</x-ui.button>
                <x-ui.button :href="$home ? route($home.'.dashboard') : route('login')">Go to dashboard</x-ui.button>
            </div>
        </div>
    </main>
</x-layouts.base>
