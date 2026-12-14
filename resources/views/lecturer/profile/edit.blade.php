<x-layouts.portal portal="lecturer" title="My Profile">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'My Profile']"
        title="My Profile"
        description="Update your personal details and keep your account secure."
    >
        <x-slot:actions>
            <x-ui.button type="submit" form="lecturer-profile-form">Save Changes</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        <x-ui.card>
            <div class="flex flex-col items-center gap-2.5 text-center">
                <x-ui.avatar :initials="$lecturer['initials']" size="xl" />
                <p class="text-h2 font-bold text-fg">{{ $lecturer['display_name'] }}</p>
                <p class="text-small font-medium text-fg-secondary">{{ $lecturer['department'] }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.badge status="brand">Faculty Supervisor</x-ui.badge>
                <x-ui.badge status="success">Active</x-ui.badge>
            </div>

            <hr class="border-line">

            <dl class="flex flex-col gap-3.5">
                <x-ui.detail label="Staff no.">{{ $lecturer['staff_no'] }}</x-ui.detail>
                <x-ui.detail label="Faculty">{{ $lecturer['faculty'] }}</x-ui.detail>
                <x-ui.detail label="Login email" class="break-all">{{ $lecturer['email'] }}</x-ui.detail>
                <x-ui.detail label="Last login">{{ $lecturer['last_login'] }}</x-ui.detail>
            </dl>
        </x-ui.card>

        <div class="flex min-w-0 flex-col gap-6">
            <form id="lecturer-profile-form" method="POST" action="{{ route('lecturer.profile.update') }}">
                @csrf
                @method('PUT')

                <x-ui.card title="Personal information">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input name="name" label="Full name" :value="$lecturer['name']" required />
                        <x-form.input name="phone" type="tel" label="Office phone" :value="$lecturer['phone']" required />
                        <x-form.input name="office" label="Office location" :value="$lecturer['office']" />
                        <x-form.input name="email" type="email" label="Email (login)" :value="$lecturer['email']" readonly disabled />
                        <x-form.select
                            name="preferred_state"
                            label="Preferred supervision state"
                            :options="['' => 'No preference'] + $states"
                            :value="$lecturer['preferred_state']"
                            hint="You supervise students placed in one state. The LI admin follows your preference while that state still needs supervisors."
                        />
                        <x-form.input name="assigned_state_display" label="Assigned supervision state" :value="$lecturer['assigned_state'] ?? 'Not assigned yet'" readonly disabled />
                    </div>
                </x-ui.card>
            </form>

            <form method="POST" action="{{ route('lecturer.profile.password') }}">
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
