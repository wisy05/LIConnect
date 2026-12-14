<x-layouts.portal portal="student" title="Request a New Company">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Find Companies', 'Request New Company']"
        title="Request a New Company"
        description="Company not listed? Students cannot add companies — send a request and the LI administrator will decide whether to add it."
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form method="POST" action="{{ route('student.companies.request.store') }}" enctype="multipart/form-data">
            @csrf

            <x-ui.card title="Company details">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="name" label="Company name" placeholder="e.g. Sinar Robotics Sdn Bhd" class="md:col-span-2" required />
                    <x-form.input name="ssm_no" label="SSM registration no." placeholder="202301012345 (1501234-X)" required />
                    <x-form.select name="industry" label="Industry" :options="$industries" placeholder="Select industry" required />
                    <x-form.textarea name="address" label="Company address" placeholder="Full address including branch (if any)" class="md:col-span-2" required />
                    <x-form.input name="contact_person" label="HR contact person" placeholder="Name" required />
                    <x-form.input name="contact_email" type="email" label="Contact email" placeholder="hr@company.com" required />
                    <x-form.input name="contact_phone" type="tel" label="Contact no." placeholder="03-xxxx xxxx" required />
                    <x-form.input name="website" type="url" label="Website" placeholder="https://" />
                    <x-form.file name="document" label="Offer letter / supporting document" accept="application/pdf" class="md:col-span-2" />
                    <x-form.textarea name="reason" label="Reason for request" placeholder="Why do you want to intern at this company?" class="md:col-span-2" required />
                </div>

                <div class="flex justify-end gap-3">
                    <x-ui.button variant="secondary" :href="route('student.companies.index')">Cancel</x-ui.button>
                    <x-ui.button type="submit">Send Request to Admin</x-ui.button>
                </div>
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="How it works">
                <x-ui.timeline :items="$steps" />
            </x-ui.card>

            <x-ui.card title="My company requests">
                <ul class="flex flex-col">
                    @foreach ($requests as $companyRequest)
                        <li class="flex items-center gap-3 border-b border-line py-3 last:border-b-0">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary-soft text-primary">
                                <x-icon name="building" class="size-4.5" />
                            </span>
                            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <p class="text-body font-semibold text-fg">{{ $companyRequest['name'] }}</p>
                                <p class="text-small font-medium text-fg-secondary">Submitted {{ $companyRequest['submitted'] }}</p>
                            </div>
                            <x-ui.status-badge :status="$companyRequest['status']" />
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
