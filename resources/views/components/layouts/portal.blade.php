@props([
    'portal',
    'title' => null,
])

{{-- Authenticated portal shell: navy sidebar + white topbar + canvas content. --}}
<x-layouts.base :title="$title" class="bg-canvas">
    <div class="flex min-h-screen">
        <x-portal.sidebar :portal="$portal" />

        <div class="flex min-w-0 flex-1 flex-col">
            <x-portal.topbar :portal="$portal" />

            <main {{ $attributes->class('flex flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8') }}>
                @if (session('status'))
                    <div class="flex items-center gap-3 rounded-md border border-success/20 bg-success-soft px-4 py-3 text-body font-medium text-success" role="status">
                        <x-icon name="check-circle" class="size-4.5" />
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="flex items-center gap-3 rounded-md border border-danger/20 bg-danger-soft px-4 py-3 text-body font-medium text-danger" role="alert">
                        <x-icon name="alert" class="size-4.5" />
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
