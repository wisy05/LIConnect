@props([
    'title' => null,
])

@php
    $roles = [
        ['icon' => 'user', 'title' => 'Students', 'text' => 'Apply, upload resume, logbook, change placement'],
        ['icon' => 'users', 'title' => 'Lecturers', 'text' => 'Monitor students, visits & expense claims'],
        ['icon' => 'building', 'title' => 'Companies', 'text' => 'Review applications & evaluate interns'],
        ['icon' => 'shield', 'title' => 'Administrators', 'text' => 'Approvals, assignments & reports'],
    ];
@endphp

{{-- Split auth shell: navy brand panel on the left, centred form card on the right. --}}
<x-layouts.base :title="$title" class="bg-canvas">
    <div class="flex min-h-screen">
        <aside class="hidden w-155 shrink-0 flex-col gap-7 bg-sidebar p-14 lg:flex">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-logo variant="dark" :size="56" />
                <span class="flex min-w-0 flex-col">
                    <span class="text-h2 font-bold text-white">{{ config('app.name') }}</span>
                    <span class="text-small font-medium text-sidebar-fg">Industrial Training Coordination &amp; Monitoring</span>
                </span>
            </a>

            <div class="flex-1"></div>

            <h2 class="text-display font-extrabold text-white">Industrial training, connected.</h2>
            <p class="text-body text-sidebar-fg">
                Applications, placements, logbooks, supervision visits and claims — in one platform for UTeM students, lecturers, companies and administrators.
            </p>

            <ul class="flex flex-col gap-7">
                @foreach ($roles as $role)
                    <li class="flex items-center gap-3.5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-md bg-sidebar-active text-white">
                            <x-icon :name="$role['icon']" class="size-5" />
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="text-body font-semibold text-white">{{ $role['title'] }}</span>
                            <span class="text-small font-medium text-sidebar-fg">{{ $role['text'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="flex-1"></div>

            <p class="text-small font-medium text-sidebar-fg">
                Universiti Teknikal Malaysia Melaka · All faculties
            </p>
        </aside>

        <main class="flex flex-1 flex-col items-center justify-center p-6 sm:p-12">
            <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2.5 lg:hidden">
                <x-logo :size="40" />
                <span class="text-h2 font-bold text-fg"><span class="text-primary">LI</span>Connect</span>
            </a>

            <div {{ $attributes->class('flex w-full max-w-120 flex-col gap-5 rounded-lg border border-line bg-surface p-6 shadow-card sm:p-9') }}>
                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.base>
