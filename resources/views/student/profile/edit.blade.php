<x-layouts.portal portal="student" title="My Profile">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'My Profile']"
        title="My Profile"
        description="Keep your personal and academic information up to date."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" href="#security">Change Password</x-ui.button>
            <x-ui.button type="submit" form="profile-form">Save Changes</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        <x-ui.card>
            <div class="flex flex-col items-center gap-2.5 text-center">
                <x-ui.avatar :initials="$student['initials']" size="xl" />
                <p class="text-h2 font-bold text-fg">{{ $student['display_name'] }}</p>
                <p class="text-small font-medium text-fg-secondary">{{ $student['matric_no'] }} · {{ $student['programme'] }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-ui.badge status="success">Account Active</x-ui.badge>
                <x-ui.badge status="brand">Eligible for LI</x-ui.badge>
            </div>

            <hr class="border-line">

            <dl class="flex flex-col gap-3.5">
                <x-ui.detail label="Email" class="break-all">{{ $student['email'] }}</x-ui.detail>
                <x-ui.detail label="Phone">{{ $student['phone'] }}</x-ui.detail>
                <x-ui.detail label="Faculty">{{ $student['faculty'] }}</x-ui.detail>
                <x-ui.detail label="Account created">{{ $student['created_at'] }}</x-ui.detail>
            </dl>
        </x-ui.card>

        <div class="flex min-w-0 flex-col gap-6">
            <form id="profile-form" method="POST" action="{{ route('student.profile.update') }}" class="flex flex-col gap-6">
                @csrf
                @method('PUT')

                <x-ui.card title="Personal information">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input name="name" label="Full name" :value="$student['name']" required />
                        <x-form.input name="matric_no" label="Matric no." :value="$student['matric_no']" readonly disabled />
                        <x-form.input name="email" type="email" label="Email" :value="$student['email']" readonly disabled />
                        <x-form.input name="phone" type="tel" label="Phone no." :value="$student['phone']" required />
                    </div>
                </x-ui.card>

                <x-ui.card title="Academic information">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.select name="programme" label="Programme" :options="$options['programmes']" :value="$student['programme']" hint="Your faculty is set from the programme." class="md:col-span-2" />
                        <x-form.input name="cgpa" type="number" step="0.01" min="0" max="4" label="Current CGPA" :value="$student['cgpa']" />
                        <x-form.select name="session" label="LI session" :options="$options['sessions']" :value="$student['session']" />
                    </div>
                </x-ui.card>
            </form>

            <form id="security" method="POST" action="{{ route('student.profile.password') }}" class="scroll-mt-24">
                @csrf
                @method('PUT')

                <x-ui.card title="Security" subtitle="Change your password regularly to keep your account secure">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-form.input name="current_password" type="password" label="Current password" placeholder="••••••••" autocomplete="current-password" class="md:col-span-2" />
                        <x-form.input name="password" type="password" label="New password" placeholder="At least 8 characters" autocomplete="new-password" />
                        <x-form.input name="password_confirmation" type="password" label="Confirm new password" placeholder="Re-enter password" autocomplete="new-password" />
                    </div>
                    <div class="flex justify-end">
                        <x-ui.button type="submit">Update Password</x-ui.button>
                    </div>
                </x-ui.card>
            </form>
        </div>
    </div>
</x-layouts.portal>
