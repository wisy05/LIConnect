<section class="bg-linear-[142deg] from-[#f5f7ff] to-[#edfaf7] to-[62.5%]">
    <div class="mx-auto flex max-w-[1440px] items-center gap-14 px-6 pt-16 pb-20 lg:px-20 lg:pt-18 lg:pb-22">
        <div class="flex min-w-0 flex-1 flex-col items-start gap-6">
            <x-ui.badge status="brand">Session 2026/2027 · Applications open</x-ui.badge>

            <h1 class="text-[40px] leading-[48px] font-extrabold text-fg sm:text-[52px] sm:leading-[62px]">
                Your industrial training journey, all in one place.
            </h1>

            <p class="text-[17px] leading-7 text-fg-secondary">
                LIConnect connects UTeM students, faculty supervisors, companies and the LI office — from finding a company and applying, to daily logbooks, supervision visits and expense claims.
            </p>

            <div class="flex flex-wrap gap-3">
                <x-ui.button :href="route('register')">Get Started</x-ui.button>
                <x-ui.button variant="secondary" href="#companies">Browse Companies</x-ui.button>
            </div>

            <dl class="flex flex-wrap gap-8 pt-3">
                @foreach ($heroStats as $stat)
                    <div class="flex flex-col-reverse gap-0.5">
                        <dt class="text-small font-medium text-fg-secondary">{{ $stat['label'] }}</dt>
                        <dd class="text-h1 font-bold text-primary">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="relative hidden h-[520px] w-[600px] shrink-0 lg:block" aria-hidden="true">
            <x-ui.image-slot
                src="images/home/hero.jpg"
                alt="Drop photo here: Hero – students at internship"
                hint="Unsplash search: “university students working laptop office”"
                icon="users"
                class="absolute top-0 left-[180px] h-[500px] w-[420px] rounded-[20px] shadow-[0_16px_40px_0_rgb(15_23_61/0.15)] [&>div]:-translate-y-[94px]"
            />

            {{-- Live, scaled-down STU-01 dashboard as the product preview. --}}
            <div class="absolute top-[200px] left-0 h-[250px] w-[380px] overflow-hidden rounded-lg border border-line bg-canvas shadow-[0_24px_48px_0_rgb(15_23_61/0.2)]" inert>
                @include('home.partials.dashboard-preview', $preview)
            </div>

            <div class="absolute top-6 left-0 flex items-center gap-2.5 rounded-lg bg-surface px-4 py-3 shadow-[0_16px_40px_0_rgb(15_23_61/0.15)]">
                <span class="flex size-9 items-center justify-center rounded-full bg-success-soft text-success">
                    <x-icon name="check-circle" class="size-5" />
                </span>
                <span class="flex flex-col whitespace-nowrap">
                    <span class="text-body font-semibold text-fg">Application accepted</span>
                    <span class="text-small font-medium text-fg-secondary">Nexora Tech · Software Intern</span>
                </span>
            </div>

            <div class="absolute top-[440px] left-[360px] flex items-center gap-2.5 rounded-lg bg-surface px-4 py-3 shadow-[0_16px_40px_0_rgb(15_23_61/0.15)]">
                <span class="flex size-9 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <x-icon name="book" class="size-5" />
                </span>
                <span class="flex flex-col whitespace-nowrap">
                    <span class="text-body font-semibold text-fg">Logbook verified</span>
                    <span class="text-small font-medium text-fg-secondary">by company supervisor · today</span>
                </span>
            </div>
        </div>
    </div>
</section>
