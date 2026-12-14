<section id="companies" class="scroll-mt-20 bg-canvas">
    <div class="mx-auto flex max-w-[1440px] flex-col items-center gap-10 px-6 py-22 lg:px-20">
        <x-home.section-heading eyebrow="Our industry partners" title="186 companies across Malaysia">
            Companies are added by the LI Office only. Can’t find yours? Log in and send a request to the admin.
        </x-home.section-heading>

        <ul class="flex w-full flex-wrap justify-center gap-4">
            @foreach ($companies as $company)
                <li class="flex w-full items-center gap-3 rounded-2xl bg-surface px-4.5 py-4 sm:w-49.25">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-md bg-primary-soft text-body font-semibold text-primary">{{ $company['initials'] }}</span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="text-body font-semibold text-fg">{{ $company['name'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">{{ $company['city'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <x-ui.button variant="secondary" :href="route('login')">View all companies</x-ui.button>
    </div>
</section>
