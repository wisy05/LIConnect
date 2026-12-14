<x-layouts.auth title="Create student account">
    <x-auth.heading title="Create student account">
        Use your UTeM student email. Your matric number is verified against the faculty list.
    </x-auth.heading>

    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="name" label="Full name" placeholder="As per IC" autocomplete="name" required />
        <x-form.input name="matric_no" label="Matric no." placeholder="B032520043" required />
        <x-form.input name="email" type="email" label="UTeM student email" placeholder="bxxxxxxxxx@student.utem.edu.my" autocomplete="email" required />
        <x-form.select name="programme" label="Programme" :options="$programmes" placeholder="Select your programme" required />
        <x-form.input name="password" type="password" label="Password" placeholder="At least 8 characters" autocomplete="new-password" required />
        <x-form.input name="password_confirmation" type="password" label="Confirm password" placeholder="Re-enter password" autocomplete="new-password" required />

        <x-ui.button type="submit" class="w-full">Create Account</x-ui.button>
    </form>

    <p class="text-center text-small font-medium text-fg-secondary">
        Already have an account? <a href="{{ route('login') }}" class="text-primary hover:underline">Log in</a>
    </p>
</x-layouts.auth>
