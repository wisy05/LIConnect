@props([
    'title' => null,
])

@php
    $links = [
        ['label' => 'Home', 'href' => route('home')],
        ['label' => 'How it works', 'href' => route('home').'#how-it-works'],
        ['label' => 'For you', 'href' => route('home').'#for-you'],
        ['label' => 'Companies', 'href' => route('home').'#companies'],
        ['label' => 'Contact', 'href' => route('home').'#contact'],
    ];
@endphp

<x-layouts.base :title="$title" class="bg-surface">
    <header class="sticky top-0 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="mx-auto flex max-w-[1440px] items-center gap-8 px-6 py-4.5 lg:px-20">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <x-logo :size="40" />
                <span class="text-h2 font-bold text-fg"><span class="text-primary">LI</span>Connect</span>
            </a>

            <nav class="hidden flex-1 items-center justify-center gap-8 md:flex" aria-label="Main">
                @foreach ($links as $link)
                    <a
                        href="{{ $link['href'] }}"
                        @class([
                            'text-body transition-colors hover:text-primary',
                            $loop->first ? 'font-semibold text-primary' : 'text-fg-secondary',
                        ])
                    >{{ $link['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-3 md:ml-0">
                <x-ui.button variant="secondary" :href="route('login')">Log In</x-ui.button>
                <x-ui.button :href="route('register')" class="hidden sm:inline-flex">Register</x-ui.button>
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer id="contact" class="bg-sidebar">
        <div class="mx-auto flex max-w-[1440px] flex-col gap-12 px-6 py-14 md:flex-row lg:px-20">
            <div class="flex min-w-0 flex-1 flex-col gap-3.5">
                <div class="flex items-center gap-2.5">
                    <x-logo variant="dark" :size="40" />
                    <span class="text-h2 font-bold text-white">{{ config('app.name') }}</span>
                </div>
                <p class="text-small font-medium text-sidebar-fg">
                    Industrial Training Coordination &amp; Monitoring System<br>
                    Universiti Teknikal Malaysia Melaka
                </p>
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 md:contents">
                <div class="flex flex-col gap-2.5 md:w-50">
                    <p class="text-body font-semibold text-white">Portals</p>
                    <a href="{{ route('login') }}" class="text-small font-medium text-sidebar-fg hover:text-white">Student</a>
                    <a href="{{ route('login') }}" class="text-small font-medium text-sidebar-fg hover:text-white">Faculty supervisor</a>
                    <a href="{{ route('login') }}" class="text-small font-medium text-sidebar-fg hover:text-white">Company</a>
                    <a href="{{ route('login') }}" class="text-small font-medium text-sidebar-fg hover:text-white">LI Office</a>
                </div>
                <div class="flex flex-col gap-2.5 md:w-50">
                    <p class="text-body font-semibold text-white">Help</p>
                    <a href="#how-it-works" class="text-small font-medium text-sidebar-fg hover:text-white">How it works</a>
                    <a href="#" class="text-small font-medium text-sidebar-fg hover:text-white">FAQ</a>
                    <a href="#" class="text-small font-medium text-sidebar-fg hover:text-white">User guide</a>
                    <a href="#" class="text-small font-medium text-sidebar-fg hover:text-white">Privacy</a>
                </div>
                <div class="flex flex-col gap-2.5 md:w-50">
                    <p class="text-body font-semibold text-white">Contact</p>
                    <a href="mailto:li.ftmk@utem.example.my" class="text-small font-medium text-sidebar-fg hover:text-white">li.ftmk@utem.example.my</a>
                    <a href="tel:062702000" class="text-small font-medium text-sidebar-fg hover:text-white">06-270 2000</a>
                    <p class="text-small font-medium text-sidebar-fg">Hang Tuah Jaya, Melaka</p>
                </div>
            </div>
        </div>
    </footer>
</x-layouts.base>
