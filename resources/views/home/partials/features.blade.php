<section class="bg-surface">
    <div class="mx-auto flex max-w-[1440px] flex-col items-center gap-16 px-6 py-22 lg:flex-row lg:px-20">
        <x-ui.image-slot
            src="images/home/supervision-visit.jpg"
            alt="Drop photo here: Lecturer supervision visit"
            hint="Unsplash search: “lecturer student meeting office”"
            icon="map-pin"
            class="h-105 w-full shrink-0 rounded-[20px] lg:w-140"
        />

        <div class="flex min-w-0 flex-1 flex-col gap-5">
            <p class="text-caption font-semibold text-primary uppercase">Stay on track</p>
            <h2 class="text-h1 font-bold text-fg">Changes, visits and claims — tracked, not lost in email.</h2>

            @foreach ($features as $feature)
                <div class="flex items-start gap-3.5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                        <x-icon :name="$feature['icon']" class="size-5.5" />
                    </span>
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <h3 class="text-h3 font-semibold text-fg">{{ $feature['title'] }}</h3>
                        <p class="text-body text-fg-secondary">{{ $feature['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
