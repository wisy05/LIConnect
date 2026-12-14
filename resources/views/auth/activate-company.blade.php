<x-layouts.auth title="Activate company account">
    <x-auth.heading title="Activate company account">
        Company accounts are created by the LI administrator only. Use the invitation link sent to your HR email to set your password.
    </x-auth.heading>

    <x-ui.alert tone="info" icon="mail">
        Invitation for {{ $invitation['company'] }} · sent by LI Office on {{ $invitation['sent_on'] }}
    </x-ui.alert>

    <form method="POST" action="{{ $action }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="company" label="Company" :value="$invitation['company']" readonly class="[&_input]:bg-subtle" />
        <x-form.input name="email" type="email" label="HR email (login)" :value="$invitation['email']" autocomplete="username" required />
        <x-form.input name="password" type="password" label="New password" placeholder="At least 8 characters" autocomplete="new-password" required />
        <x-form.input name="password_confirmation" type="password" label="Confirm password" placeholder="Re-enter password" autocomplete="new-password" required />

        <x-ui.button type="submit" class="w-full">Activate Account</x-ui.button>
    </form>

    <p class="text-center text-small font-medium text-fg-secondary">
        Company not registered yet? Contact the LI Office at
        <a href="mailto:li.ftmk@utem.example.my" class="text-primary hover:underline">li.ftmk@utem.example.my</a>
    </p>
</x-layouts.auth>
