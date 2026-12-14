<section class="bg-canvas">
    <div class="mx-auto max-w-[1440px] px-6 pb-22 lg:px-20">
        <div class="flex flex-col gap-8 rounded-[28px] bg-linear-[167deg] from-primary to-accent to-[62.5%] px-8 py-14 md:flex-row md:items-center lg:px-16">
            <div class="flex min-w-0 flex-1 flex-col gap-2.5 text-white">
                <h2 class="text-display font-extrabold">Ready to start your LI?</h2>
                <p class="text-body">Log in with your UTeM account. Company not listed? Request it from the LI Office after you log in.</p>
            </div>
            <div class="flex flex-wrap gap-8">
                <x-ui.button variant="secondary" :href="route('register')">Student Register</x-ui.button>
                <x-ui.button variant="secondary" :href="route('login')">Log In</x-ui.button>
            </div>
        </div>
    </div>
</section>
