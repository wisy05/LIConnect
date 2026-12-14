@php
    use App\Support\Status;

    $selectedStudent = (int) old('student', request('student', $students[0]['id'] ?? null));
@endphp

<x-layouts.portal portal="lecturer" title="Supervision Visits">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Supervision Visits']"
        title="Supervision Visits"
        description="Plan and record visits to students at their internship location."
    >
        <x-slot:actions>
            <x-ui.button data-modal-open="record-visit">Record Visit</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <x-ui.table :headers="['Student' => '', 'Company & Location' => 'w-65', 'Visit date' => 'w-37.5', 'Mode' => 'w-30', 'Status' => 'w-32', 'Claim' => 'w-40']">
        @foreach ($visits as $visit)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$visit['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $visit['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $visit['programme'] }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="flex min-w-0 flex-col">
                        <span>{{ $visit['company'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">{{ $visit['location'] }}</span>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ $visit['date'] }}</td>
                <td><x-ui.status-badge :status="$visit['mode']" /></td>
                <td>
                    <div class="flex flex-col items-start gap-1.5">
                        <x-ui.status-badge :status="$visit['status']" />
                        @if ($visit['can_complete'])
                            <form method="POST" action="{{ route('lecturer.visits.complete', $visit['id']) }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="This visit date has passed – mark it as completed"
                                    class="group inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-line-strong bg-surface px-2.5 py-1 text-small font-medium text-fg-secondary transition-colors hover:border-success hover:bg-success-soft hover:text-success focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-success"
                                >
                                    <x-icon name="check-circle" class="size-3.5 opacity-70 transition-opacity group-hover:opacity-100" />
                                    Mark as completed
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
                <td>
                    @if ($visit['can_claim'])
                        <x-ui.button :href="route('lecturer.claims.create', ['visit' => $visit['id']])" class="whitespace-nowrap">Claim now</x-ui.button>
                    @elseif ($visit['claim'])
                        <x-ui.badge :status="Status::tone($visit['claim_status'])">{{ $visit['claim'] }} · {{ $visit['claim_status'] }}</x-ui.badge>
                    @elseif ($visit['mode'] === 'Online')
                        Not claimable
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.modal id="record-visit" title="Record supervision visit" subtitle="Visit details are saved to the student’s placement record">
        <form method="POST" action="{{ route('lecturer.visits.store') }}" class="flex flex-col gap-4" data-visit-form>
            @csrf

            <x-form.select name="student" label="Student" data-visit-student>
                @foreach ($students as $student)
                    <option value="{{ $student['id'] }}" data-estimate="{{ $student['estimate'] }}" data-cap="{{ $student['cap'] ?? 0 }}" data-location="{{ $student['location'] }}" @selected($student['id'] === $selectedStudent)>{{ $student['label'] }}</option>
                @endforeach
            </x-form.select>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form.select name="mode" label="Visit mode" :options="$modes" value="online" data-visit-mode />
                <x-form.input name="visit_at" type="datetime-local" label="Visit date & time" icon="calendar" />
            </div>

            <x-form.input name="meeting_link" type="url" label="Meeting link" placeholder="https://meet.example.com/abc-defg" data-visit-link />
            <x-form.textarea name="notes" label="Visit notes" placeholder="Discussion with student and company supervisor…" />

            <x-ui.alert tone="warning" icon="alert" title="Above the claim capping – online visit recommended" data-visit-warning>
                Estimated cost to <span data-visit-location></span> (≈ RM <span data-visit-estimate></span>) exceeds the {{ $cappingYear }} claim capping for <span data-visit-location></span> (RM <span data-visit-cap></span> per visit). Online visits are not claimable.
            </x-ui.alert>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="secondary" data-modal-close>Cancel</x-ui.button>
                <x-ui.button type="submit">Save Visit</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.portal>
