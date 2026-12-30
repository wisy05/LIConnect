<x-layouts.portal portal="supervisor" title="Evaluation Visit">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Evaluation Visit']"
        title="Evaluation Visit"
        description="Review supervision visit requests from faculty supervisors."
    />

    @if (session('status'))
        <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert tone="danger">
            Please check the visit response details and try again.
        </x-ui.alert>
    @endif

    <x-ui.table :headers="['Intern' => '', 'Faculty supervisor' => 'w-44', 'Visit date' => 'w-32', 'Mode' => 'w-24', 'Response' => 'w-36', '' => 'w-44']">
        @forelse ($visits as $visit)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$visit['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $visit['student'] }}</span>
                            <span class="text-small text-fg-secondary">{{ $visit['company'] }}</span>
                        </div>
                    </div>
                </td>
                <td>{{ $visit['lecturer'] }}</td>
                <td class="whitespace-nowrap">
                    {{ $visit['date'] }}
                    <span class="block text-small text-fg-secondary">{{ $visit['time'] }}</span>
                </td>
                <td>{{ $visit['mode'] }}</td>
                <td>
                    @if ($visit['response'] === 'accepted')
                        <x-ui.status-badge status="Verified">Accepted</x-ui.status-badge>
                    @elseif ($visit['response'] === 'alternative_proposed')
                        <x-ui.status-badge status="Pending">Alternative proposed</x-ui.status-badge>
                    @else
                        <x-ui.status-badge status="Pending">Awaiting response</x-ui.status-badge>
                    @endif
                </td>
                <td>
                    @if ($visit['can_respond'])
                        <a href="#visit-{{ $visit['id'] }}" class="text-small font-semibold text-primary hover:underline">Respond to request</a>
                    @else
                        <span class="text-small text-fg-secondary">Response submitted</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td colspan="6" class="bg-surface-secondary/40">
                    <div id="visit-{{ $visit['id'] }}" class="flex flex-col gap-3">
                        @if ($visit['notes'])
                            <p class="text-small"><span class="font-semibold">Lecturer notes:</span> {{ $visit['notes'] }}</p>
                        @endif
                        @if ($visit['meeting_link'])
                            <p class="text-small"><span class="font-semibold">Meeting link:</span> <a class="text-primary underline" href="{{ $visit['meeting_link'] }}" target="_blank" rel="noopener">{{ $visit['meeting_link'] }}</a></p>
                        @endif

                        @if ($visit['response'] === 'alternative_proposed')
                            <x-ui.alert tone="warning" title="Alternative date proposed">
                                {{ $visit['proposed_date'] }} at {{ $visit['proposed_time'] }}.
                                Reason: {{ $visit['response_reason'] }}
                                <span class="block">Submitted {{ $visit['responded_at'] }}. Awaiting faculty supervisor confirmation.</span>
                            </x-ui.alert>
                        @elseif ($visit['response'] === 'accepted')
                            <p class="text-small text-success">You accepted this visit on {{ $visit['responded_at'] }}.</p>
                        @elseif ($visit['can_respond'])
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                <form method="POST" action="{{ route('supervisor.visits.respond', $visit['id']) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <input type="hidden" name="decision" value="accept">
                                    <p class="text-small font-semibold text-fg">Accept the proposed date</p>
                                    <p class="text-small text-fg-secondary">Confirm that the company can accommodate this visit.</p>
                                    <x-ui.button type="submit" variant="success">Accept date</x-ui.button>
                                </form>

                                <form method="POST" action="{{ route('supervisor.visits.respond', $visit['id']) }}" class="flex flex-col gap-2">
                                    @csrf
                                    <input type="hidden" name="decision" value="propose">
                                    <p class="text-small font-semibold text-fg">Propose another date</p>
                                    <x-form.input name="proposed_visit_date" type="datetime-local" label="Alternative date & time" required />
                                    <x-form.textarea name="reason" label="Reason / justification" placeholder="Explain why the original date cannot be accepted…" required />
                                    <x-ui.button type="submit" variant="secondary">Submit alternative date</x-ui.button>
                                </form>
                            </div>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-fg-secondary">There are no supervision visit requests yet.</td>
            </tr>
        @endforelse
    </x-ui.table>
</x-layouts.portal>
