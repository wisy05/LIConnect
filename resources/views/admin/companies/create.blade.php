@php
    $branchRows = old('branches', $branches);
@endphp

<x-layouts.portal portal="admin" title="Add New Company">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Companies', 'Add Company']"
        title="Add New Company"
        description="Only the LI administrator can register a company. Students can only send requests."
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <form id="company-form" method="POST" action="{{ route('admin.companies.store') }}" enctype="multipart/form-data" class="flex min-w-0 flex-col gap-6">
            @csrf
            <input type="hidden" name="source" value="{{ $sourceKey }}">

            <x-ui.card title="Company details">
                <x-form.input name="name" label="Company name" placeholder="e.g. Sinar Robotics Sdn Bhd" :value="$prefill['name'] ?? null" />

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="ssm_no" label="SSM registration no." placeholder="202301012345 (1501234-X)" :value="$prefill['ssm_no'] ?? null" />
                    <x-form.select name="industry" label="Industry" placeholder="Select industry" :options="$industries" :value="$prefill['industry'] ?? null" />
                </div>

                <x-form.textarea name="address" label="Headquarters address" placeholder="Full address" rows="3" :value="$prefill['address'] ?? null" />

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="email" type="email" label="Contact email" placeholder="hr@company.com" :value="$prefill['email'] ?? null" />
                    <x-form.input name="phone" type="tel" label="Contact no." placeholder="03-xxxx xxxx" :value="$prefill['phone'] ?? null" />
                    <x-form.input name="website" type="url" label="Website" placeholder="https://" :value="$prefill['website'] ?? null" />
                    <x-form.select name="approval_status" label="Approval status" :options="$approvalStatuses" value="approved" />
                </div>

                <x-form.file name="certificate" label="SSM certificate / MoU" placeholder="PDF, max 5MB" accept=".pdf" />
            </x-ui.card>

            <x-ui.card title="Company HR account" subtitle="An invitation email is sent so HR can activate the account (AUTH-03)">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="hr_name" label="HR contact name" placeholder="Pn. Zarina Hassan" :value="$prefill['hr_name'] ?? null" />
                    <x-form.input name="hr_email" type="email" label="HR login email" placeholder="hr@sinarrobotics.example.my" :value="$prefill['hr_email'] ?? null" />
                </div>
            </x-ui.card>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="secondary" :href="route('admin.companies.index')">Cancel</x-ui.button>
                <x-ui.button type="submit">Save &amp; Send Invitation</x-ui.button>
            </div>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Source of this company">
                <form method="GET" action="{{ route('admin.companies.create') }}">
                    <x-form.select name="source" label="Added from" :options="$sources" :value="$sourceKey" data-auto-submit />
                    <noscript><x-ui.button type="submit" variant="secondary" class="mt-3">Load</x-ui.button></noscript>
                </form>

                @if ($companyRequest)
                    <div class="flex items-start gap-3">
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <p class="text-body font-semibold text-fg">Requested by {{ $companyRequest['student'] }}</p>
                            <p class="text-small font-medium text-fg-secondary">{{ $companyRequest['date'] }} · details pre-filled from request</p>
                        </div>
                        <x-ui.status-badge :status="$companyRequest['status']" />
                    </div>
                @endif

                <x-ui.alert tone="info" icon="alert">
                    Choose “Direct entry by admin” to add a company without a student request.
                </x-ui.alert>
            </x-ui.card>

            <x-ui.card title="Branches" subtitle="Optional – add branch locations">
                <template data-branch-icon><x-icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-primary" /></template>
                <ul class="flex flex-col gap-3" data-branch-list>
                    @foreach ($branchRows as $index => $branch)
                        <li class="flex items-start gap-3">
                            <x-icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-primary" />
                            <div class="flex min-w-0 flex-1 flex-col">
                                <span class="text-body font-semibold text-fg">{{ $branch['name'] }}</span>
                                <span class="text-small font-medium text-fg-secondary">{{ $branch['address'] }}</span>
                            </div>
                            <input type="hidden" form="company-form" name="branches[{{ $index }}][name]" value="{{ $branch['name'] }}">
                            <input type="hidden" form="company-form" name="branches[{{ $index }}][address]" value="{{ $branch['address'] }}">
                        </li>
                    @endforeach
                </ul>

                <div class="flex flex-col gap-3" data-branch-form hidden>
                    <x-form.input name="new_branch_name" label="Branch name" placeholder="e.g. Johor Bahru branch" form="branch-none" />
                    <x-form.input name="new_branch_address" label="Area / address" placeholder="e.g. Iskandar Puteri" form="branch-none" />
                    <div class="flex justify-end">
                        <x-ui.button variant="secondary" data-branch-save>Add to list</x-ui.button>
                    </div>
                </div>

                <x-ui.button variant="ghost" icon="plus" class="self-start" data-branch-add>Add branch</x-ui.button>
            </x-ui.card>

            <x-ui.alert tone="warning" icon="alert">
                Students cannot add companies. Their requests appear under Companies › New requests for your review.
            </x-ui.alert>
        </div>
    </div>
</x-layouts.portal>
