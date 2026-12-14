<x-layouts.auth title="Choose a new password">
    <x-auth.heading title="Choose a new password">
        Use at least 8 characters with a mix of letters and numbers.
    </x-auth.heading>

    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" type="email" label="Registered email" :value="$email" autocomplete="email" required />
        <x-form.input name="password" type="password" label="New password" placeholder="New password" autocomplete="new-password" required autofocus />
        <x-form.input name="password_confirmation" type="password" label="Confirm new password" placeholder="Confirm password" autocomplete="new-password" required />

        <x-ui.button type="submit" class="w-full">Reset Password</x-ui.button>
    </form>

    <p class="text-center text-small font-medium text-fg-secondary">
        Back to <a href="{{ route('login') }}" class="text-primary hover:underline">Log in</a>
    </p>
</x-layouts.auth>
