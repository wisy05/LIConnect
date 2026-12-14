<section id="for-you" class="scroll-mt-20 bg-surface">
    <div class="mx-auto flex max-w-[1440px] flex-col items-center gap-10 px-6 py-22 lg:px-20">
        <x-home.section-heading eyebrow="Built for everyone in LI" title="One platform, four portals">
            Choose your role to see what you can do in LIConnect.
        </x-home.section-heading>

        <div class="grid w-full grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($portals as $portal)
                <article class="flex min-h-104.5 flex-col gap-4 rounded-[20px] bg-canvas p-7">
                    <span @class(['flex size-13 items-center justify-center rounded-lg bg-surface', $portal['tone']])>
                        <x-icon :name="$portal['icon']" class="size-6.5" />
                    </span>
                    <h3 class="text-h2 font-bold text-fg">{{ $portal['title'] }}</h3>
                    <ul class="flex flex-col gap-4">
                        @foreach ($portal['features'] as $feature)
                            <li class="flex items-center gap-2 text-body text-fg-secondary">
                                <x-icon name="check" class="size-4 text-success" />
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex-1"></div>
                    <x-ui.button variant="secondary" :href="route('login')" class="w-full">{{ $portal['cta'] }}</x-ui.button>
                </article>
            @endforeach
        </div>
    </div>
</section>
