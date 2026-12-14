<x-layouts.portal portal="lecturer" title="Placement Change Requests">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Change Requests']"
        title="Placement Change Requests"
        description="You are the first approver. Approved requests go to the LI administrator."
    />

    <x-ui.table :headers="['Request' => 'w-37.5', 'Student' => 'w-72', 'From → To' => '', 'Submitted' => 'w-32.5', 'Your decision' => 'w-31']">
        @foreach ($requests as $row)
            <tr @class(['[&>td]:bg-primary-soft/50' => $row['id'] === ($changeRequest['id'] ?? null)])>
                <td class="font-semibold whitespace-nowrap">
                    <a href="{{ route('lecturer.change-requests.index', ['request' => $row['id']]) }}" class="hover:text-primary">{{ $row['code'] }}</a>
                </td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$row['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $row['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $row['programme'] }}</span>
                        </div>
                    </div>
                </td>
                <td>{{ $row['route'] }}</td>
                <td class="whitespace-nowrap">{{ $row['submitted'] }}</td>
                <td><x-ui.status-badge :status="$row['status']" /></td>
            </tr>
        @endforeach
    </x-ui.table>

    @if ($changeRequest)
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <x-ui.card :title="$changeRequest['code'].' · '.$changeRequest['name']" :subtitle="$changeRequest['type']" class="min-w-0">
            <x-slot:actions>
                <x-ui.status-badge :status="$changeRequest['status']" />
            </x-slot:actions>

            <x-ui.stepper :steps="$changeRequest['steps']" />

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.detail label="Current placement">{{ $changeRequest['current'] }}</x-ui.detail>
                <x-ui.detail label="Requested placement">{{ $changeRequest['requested'] }}</x-ui.detail>
                <x-ui.detail label="Supporting document">{{ $changeRequest['document'] }}</x-ui.detail>
                <x-ui.detail label="Days completed">{{ $changeRequest['days_completed'] }}</x-ui.detail>
            </dl>

            <div class="flex flex-col gap-1">
                <p class="text-small font-medium text-fg-secondary">Justification</p>
                <p class="text-body text-fg">{{ $changeRequest['justification'] }}</p>
            </div>
        </x-ui.card>

        @if ($changeRequest['status'] === 'Pending')
            <form method="POST" action="{{ route('lecturer.change-requests.decide', $changeRequest['id']) }}">
                @csrf

                <x-ui.card title="Your decision">
                    <x-form.textarea name="remarks" label="Remarks" placeholder="Remarks are recorded in CHANGE_APPROVAL…" />

                    <x-ui.alert tone="info" icon="alert">
                        After you approve, the request is forwarded to the LI administrator, then to the new company/branch for confirmation.
                    </x-ui.alert>

                    <div class="flex flex-wrap justify-end gap-3">
                        <x-ui.button type="submit" name="decision" value="reject" variant="danger">Reject</x-ui.button>
                        <x-ui.button type="submit" name="decision" value="approve" variant="success">Approve</x-ui.button>
                    </div>
                </x-ui.card>
            </form>
        @else
            <x-ui.card title="Your decision">
                <dl class="flex flex-col gap-3.5">
                    <x-ui.detail label="Decision"><x-ui.status-badge :status="$changeRequest['status']" /></x-ui.detail>
                    <x-ui.detail label="Remarks">{{ $changeRequest['remarks'] }}</x-ui.detail>
                </dl>
            </x-ui.card>
        @endif
    </div>
    @else
        <x-ui.alert tone="info" icon="alert">No placement change requests have been sent to you yet.</x-ui.alert>
    @endif
</x-layouts.portal>
