<x-layouts.portal portal="company" title="Company Profile">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Company Profile']"
        title="Company Profile"
        description="This information is shown to students when they search for companies."
    >
        <x-slot:actions>
            <x-ui.button type="submit" form="company-profile-form">Save Changes</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <form id="company-profile-form" method="POST" action="{{ route('company.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <x-ui.card title="Company information">
                <x-slot:actions>
                    <x-ui.status-badge :status="$company['status']" />
                </x-slot:actions>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="name" label="Company name" :value="$company['name']" class="md:col-span-2" required />
                    <x-form.input name="ssm_no" label="SSM registration no." :value="$company['ssm_no']" required />
                    <x-form.select name="industry" label="Industry" :options="$industries" :value="$company['industry']" required />
                    <x-form.textarea name="address" label="Headquarters address" :value="$company['address']" class="md:col-span-2" required />
                    <x-form.input name="email" type="email" label="Contact email" :value="$company['email']" required />
                    <x-form.input name="phone" type="tel" label="Contact no." :value="$company['phone']" required />
                    <x-form.textarea name="about" label="About the company" :value="$company['about']" class="md:col-span-2" />
                    <x-form.file name="logo" label="Company logo" placeholder="PNG/JPG, max 2MB" accept="image/png,image/jpeg" class="md:col-span-2" />
                </div>
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Branches" subtitle="Students may be placed at any branch">
                <x-slot:actions>
                    <x-ui.button variant="secondary">Add</x-ui.button>
                </x-slot:actions>

                <ul class="flex flex-col">
                    @foreach ($branches as $branch)
                        <x-ui.list-item :icon="$branch['icon']" :title="$branch['name']" :text="$branch['address']">
                            @if ($branch['status'] === 'HQ')
                                <x-ui.badge status="brand">HQ</x-ui.badge>
                            @else
                                <x-ui.status-badge :status="$branch['status']" />
                            @endif
                        </x-ui.list-item>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Company supervisors" subtitle="Staff who supervise and evaluate interns">
                <x-slot:actions>
                    <x-ui.button variant="secondary">Add</x-ui.button>
                </x-slot:actions>

                <ul class="flex flex-col">
                    @foreach ($supervisors as $supervisor)
                        <x-ui.list-item :initials="$supervisor['initials']" :title="$supervisor['name']" :text="$supervisor['role']" />
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
