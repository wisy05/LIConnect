<x-layouts.auth title="Reset your password">
    <x-auth.heading title="Reset your password">
        Enter your registered email. We will send a secure reset link valid for 30 minutes.
    </x-auth.heading>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="email" type="email" label="Registered email" placeholder="name@example.com" autocomplete="email" required autofocus />

        <x-ui.button type="submit" class="w-full">Send Reset Link</x-ui.button>
    </form>

    @if (session('status'))
        <x-ui.alert tone="success" icon="mail">{{ session('status') }}</x-ui.alert>
    @endif

    <p class="text-center text-small font-medium text-fg-secondary">
        Back to <a href="{{ route('login') }}" class="text-primary hover:underline">Log in</a>
    </p>
</x-layouts.auth>
