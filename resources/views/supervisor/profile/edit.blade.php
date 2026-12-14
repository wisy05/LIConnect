<x-layouts.portal portal="supervisor" title="My Profile">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'My Profile']"
        title="My Profile"
        description="Update your personal details and keep your account secure."
    >
        <x-slot:actions>
            <x-ui.button type="submit" form="supervisor-profile-form">Save Changes</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        <x-ui.card>
            <div class="flex flex-col items-center gap-2.5 text-center">
                <x-ui.avatar :initials="$supervisor['initials']" size="xl" />
                <p class="text-h2 font-bold text-fg">{{ $supervisor['display_name'] }}</p>
                <p class="text-small font-medium text-fg-secondary">{{ $supervisor['job_title'] }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.badge status="brand">Company Supervisor</x-ui.badge>
                <x-ui.badge status="success">Active</x-ui.badge>
            </div>

            <hr class="border-line">

            <dl class="flex flex-col gap-3.5">
                <x-ui.detail label="Company">{{ $supervisor['company'] }}</x-ui.detail>
                <x-ui.detail label="Branch">{{ $supervisor['branch'] }}</x-ui.detail>
                <x-ui.detail label="Login email" class="break-all">{{ $supervisor['email'] }}</x-ui.detail>
                <x-ui.detail label="Last login">{{ $supervisor['last_login'] }}</x-ui.detail>
            </dl>
        </x-ui.card>

        <div class="flex min-w-0 flex-col gap-6">
            <form id="supervisor-profile-form" method="POST" action="{{ route('supervisor.profile.update') }}">
                @csrf
                @method('PUT')

                <x-ui.card title="Personal information">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input name="name" label="Full name" :value="$supervisor['name']" required />
                        <x-form.input name="phone" type="tel" label="Contact number" :value="$supervisor['phone']" required />
                        <x-form.input name="job_title" label="Job title" :value="$supervisor['job_title']" required />
                        <x-form.input name="email" type="email" label="Email (login)" :value="$supervisor['email']" readonly disabled />
                    </div>
                </x-ui.card>
            </form>

            <form method="POST" action="{{ route('supervisor.profile.password') }}">
                @csrf
                @method('PUT')

                <x-ui.card title="Change password" subtitle="Use at least 8 characters with a mix of letters and numbers">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input name="current_password" type="password" label="Current password" placeholder="••••••••" autocomplete="current-password" class="md:col-span-2" />
                        <x-form.input name="password" type="password" label="New password" placeholder="New password" autocomplete="new-password" />
                        <x-form.input name="password_confirmation" type="password" label="Confirm new password" placeholder="Confirm password" autocomplete="new-password" />
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit">Update Password</x-ui.button>
                    </div>
                </x-ui.card>
            </form>
        </div>
    </div>
</x-layouts.portal>
