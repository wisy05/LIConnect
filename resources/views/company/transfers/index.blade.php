<x-layouts.portal portal="company" title="Transfer Requests">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Transfer Requests']"
        title="Transfer Requests"
        description="Placement-change requests that need confirmation from your company or branch."
    />

    <x-ui.alert tone="brand" title="Your confirmation is the last step">
        These requests were already approved by the faculty supervisor and LI administrator. Once you confirm, the student’s placement record is updated.
    </x-ui.alert>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
        <div class="flex flex-col gap-6">
            <x-ui.card title="Pending confirmation">
                <ul class="flex flex-col">
                    @forelse ($pending as $transfer)
                        <x-ui.list-item
                            :initials="$transfer['initials']"
                            :title="$transfer['name']"
                            :text="$transfer['route']"
                            :href="route('company.transfers.index', ['transfer' => $transfer['id']])"
                            :active="$detail && $detail['id'] === $transfer['id']"
                        >
                            <x-ui.status-badge :status="$transfer['status']" />
                        </x-ui.list-item>
                    @empty
                        <li class="py-3 text-small font-medium text-fg-secondary">No requests waiting for you.</li>
                    @endforelse
                </ul>
            </x-ui.card>

            <x-ui.card title="History">
                <ul class="flex flex-col">
                    @forelse ($history as $transfer)
                        <x-ui.list-item :initials="$transfer['initials']" :title="$transfer['name']" :text="$transfer['route']">
                            <x-ui.status-badge :status="$transfer['status']" />
                        </x-ui.list-item>
                    @empty
                        <li class="py-3 text-small font-medium text-fg-secondary">No decisions yet.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>

        @if ($detail)
            <form method="POST" action="{{ route('company.transfers.decide', $detail['id']) }}">
                @csrf

                <x-ui.card :title="'#'.$detail['reference'].' · '.$detail['name']" :subtitle="$detail['summary']">
                    <x-slot:actions>
                        <x-ui.status-badge :status="$detail['status']" />
                    </x-slot:actions>

                    <x-ui.stepper :steps="$detail['steps']" />

                    <dl class="grid grid-cols-1 gap-x-4 gap-y-3.5 sm:grid-cols-2">
                        <x-ui.detail label="From">{{ $detail['from'] }}</x-ui.detail>
                        <x-ui.detail label="To">{{ $detail['to'] }}</x-ui.detail>
                        <x-ui.detail label="Justification">{{ $detail['justification'] }}</x-ui.detail>
                        <x-ui.detail label="Document">{{ $detail['document'] }}</x-ui.detail>
                    </dl>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-form.select
                            name="supervisor"
                            label="New company supervisor"
                            :options="$supervisors"
                            placeholder="Select a supervisor"
                            :hint="$detail['supervisor_hint'] ? 'Student suggested: '.$detail['supervisor_hint'] : null"
                        />
                        <x-form.input name="report_date" type="date" icon="calendar" label="Report date at new branch" :value="$detail['report_date']" />
                        <x-form.textarea name="remarks" label="Remarks" placeholder="Optional" class="sm:col-span-2" />
                    </div>

                    <div class="flex justify-end gap-3">
                        <x-ui.button type="submit" name="decision" value="reject" variant="danger" formnovalidate>Reject</x-ui.button>
                        <x-ui.button type="submit" name="decision" value="confirm" variant="success">Confirm Transfer</x-ui.button>
                    </div>
                </x-ui.card>
            </form>
        @else
            <x-ui.card title="No transfers to confirm" subtitle="Requests appear here after the faculty supervisor and LI administrator approve them." />
        @endif
    </div>
</x-layouts.portal>
