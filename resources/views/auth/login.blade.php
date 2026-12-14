<x-layouts.auth title="Log in">
    <x-auth.heading title="Log in to LIConnect">
        One login for students, lecturers, companies, company supervisors and administrators. Your role is detected automatically.
    </x-auth.heading>

    @if (session('status'))
        <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="email" type="email" label="Email" placeholder="Enter your email" autocomplete="username" required autofocus />
        <x-form.input name="password" type="password" label="Password" placeholder="••••••••" autocomplete="current-password" required />

        <div class="flex items-center gap-2 text-small font-medium text-primary">
            <label class="inline-flex cursor-pointer items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line-strong accent-primary">
                Remember me
            </label>
            <span aria-hidden="true">·</span>
            <a href="{{ route('password.request') }}" class="hover:underline">Forgot password?</a>
        </div>

        <x-ui.button type="submit" class="w-full">Log In</x-ui.button>
    </form>

    <p class="text-center text-small font-medium text-fg-secondary">
        New student? <a href="{{ route('register') }}" class="text-primary hover:underline">Register</a>
        · Companies are registered by the LI Office
    </p>
</x-layouts.auth>
