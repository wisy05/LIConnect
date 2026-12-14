<section id="how-it-works" class="scroll-mt-20 bg-canvas">
    <div class="mx-auto flex max-w-[1440px] flex-col items-center gap-10 px-6 py-22 lg:px-20">
        <x-home.section-heading eyebrow="How it works" title="From application to evaluation in 4 steps" />

        <ol class="grid w-full grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($steps as $step)
                <li class="flex flex-col gap-3.5 rounded-[20px] bg-surface p-7">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center rounded-full bg-primary text-h3 font-semibold text-white">{{ $loop->iteration }}</span>
                        <x-icon :name="$step['icon']" class="size-6 text-primary" />
                    </div>
                    <h3 class="text-h2 font-bold text-fg">{{ $step['title'] }}</h3>
                    <p class="text-body text-fg-secondary">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
