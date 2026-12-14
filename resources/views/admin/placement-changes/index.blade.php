<x-layouts.portal portal="admin" title="Placement Changes">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Placement Changes']"
        title="Placement Changes"
        description="Structured workflow: Student → Lecturer → Admin → New company."
    />

    <x-ui.tabs :tabs="$tabs" param="stage" />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[440px_minmax(0,1fr)]">
        <x-ui.card title="Requests">
            <ul class="flex flex-col">
                @forelse ($requests as $row)
                    <x-ui.list-item
                        :initials="$row['initials']"
                        :title="$row['code'].' · '.$row['name']"
                        :text="$row['route']"
                        :href="route('admin.placement-changes.index', ['stage' => request('stage'), 'request' => $row['id']])"
                        :active="$row['id'] === ($changeRequest['id'] ?? null)"
                    >
                        <x-ui.status-badge :status="$row['status']" />
                    </x-ui.list-item>
                @empty
                    <li class="py-3 text-body text-fg-secondary">No requests in this stage.</li>
                @endforelse
            </ul>
        </x-ui.card>

        @if ($changeRequest)
        <form method="POST" action="{{ route('admin.placement-changes.decide', $changeRequest['id']) }}" class="min-w-0">
            @csrf

            <x-ui.card :title="$changeRequest['code'].' · '.$changeRequest['name']" :subtitle="$changeRequest['type']">
                <x-slot:actions>
                    <x-ui.status-badge :status="$changeRequest['status']" />
                </x-slot:actions>

                <x-ui.stepper :steps="$changeRequest['steps']" />

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($changeRequest['details'] as $label => $value)
                        <x-ui.detail :label="$label">{{ $value }}</x-ui.detail>
                    @endforeach
                </dl>

                @if ($changeRequest['can_decide'])
                <x-form.textarea name="remarks" label="Remarks" placeholder="Recorded in CHANGE_APPROVAL…" hint="Required when rejecting." />

                <div class="flex flex-wrap justify-end gap-3">
                    <x-ui.button type="submit" name="decision" value="reject" variant="danger">Reject</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="approve" variant="success">Approve &amp; Forward</x-ui.button>
                </div>
                @endif
            </x-ui.card>
        </form>
        @endif
    </div>
</x-layouts.portal>
