<x-layouts.portal portal="admin" :title="'Review: '.$companyRequest['name']">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Companies', str($companyRequest['name'])->before(' Sdn')->toString()]"
        :title="'Review: '.$companyRequest['name']"
        :description="'Requested by '.$companyRequest['requested_by']"
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <x-ui.card title="Company details (from request)" class="min-w-0">
            <x-slot:actions>
                <x-ui.status-badge :status="$companyRequest['status']" />
            </x-slot:actions>

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($companyRequest['details'] as $label => $value)
                    <x-ui.detail :label="$label">{{ $value }}</x-ui.detail>
                @endforeach
            </dl>

            <hr class="border-line">

            <div class="flex flex-col gap-1">
                <p class="text-small font-medium text-fg-secondary">Reason given by student</p>
                <p class="text-body text-fg">{{ $companyRequest['reason'] }}</p>
            </div>

            <ul class="flex flex-col">
                <x-ui.list-item icon="file" tone="danger" :title="$companyRequest['document']['name']" :text="$companyRequest['document']['meta']">
                    @if ($companyRequest['document']['url'])
                        <a
                            href="{{ $companyRequest['document']['url'] }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-line-strong bg-surface px-3 py-1 text-small font-semibold text-fg-secondary transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        >
                            <x-icon name="eye" class="size-3.5" />
                            Preview
                        </a>
                    @else
                        <span class="shrink-0 rounded-full bg-subtle px-3 py-1 text-small font-medium text-fg-muted">Not available</span>
                    @endif
                </x-ui.list-item>
            </ul>
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Verification checklist">
                <ul class="flex flex-col">
                    @foreach ($companyRequest['checklist'] as $check)
                        <x-ui.list-item
                            :icon="$check['passed'] ? 'check-circle' : 'alert'"
                            :tone="$check['passed'] ? 'success' : 'warning'"
                            :title="$check['label']"
                        />
                    @endforeach
                </ul>
            </x-ui.card>

            @if ($companyRequest['status'] === 'Pending')
                <form method="POST" action="{{ route('admin.company-requests.decide', $companyRequest['id']) }}">
                    @csrf

                    <x-ui.card title="Decision">
                        @error('decision')
                            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
                        @enderror

                        <x-form.textarea name="remarks" label="Remarks to student" placeholder="Optional message…" hint="Required when rejecting." />

                        <x-ui.alert tone="info" icon="alert">
                            On approval, a company account invitation is emailed to the HR contact.
                        </x-ui.alert>

                        <div class="flex flex-wrap justify-end gap-3">
                            <x-ui.button type="submit" name="decision" value="reject" variant="danger">Reject</x-ui.button>
                            <x-ui.button type="submit" name="decision" value="approve" variant="success">Approve Company</x-ui.button>
                        </div>
                    </x-ui.card>
                </form>
            @endif
        </div>
    </div>
</x-layouts.portal>
