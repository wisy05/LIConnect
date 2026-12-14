<x-layouts.portal portal="student" title="Daily Logbook">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Daily Logbook']"
        title="Daily Logbook"
        description="Record your daily tasks. Your company supervisor verifies each entry."
    >
        <x-slot:actions>
            @if ($hasPlacement)
                <x-ui.button variant="secondary" icon="download" :href="route('student.logbook.export', request()->only(['q', 'week', 'status']))">Export PDF</x-ui.button>
            @endif
            @if ($hasPlacement)
                <x-ui.button data-modal-open="new-entry">New Entry</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($hasPlacement)
        <x-ui.alert tone="info" icon="alert" title="No placement yet">
            The logbook opens once your internship placement has been approved.
        </x-ui.alert>
    @endunless

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <form method="GET" action="{{ route('student.logbook.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <x-ui.search-input placeholder="Search entries…" />
        <div class="flex flex-wrap gap-3">
            <x-ui.filter-select name="week" label="All weeks" :options="$weeks" />
            <x-ui.filter-select name="status" label="All status" :options="$statuses" />
        </div>
    </form>

    <x-ui.table :headers="['Date' => 'w-32.5', 'Tasks / activities' => '', 'Hours' => 'w-20', 'Status' => 'w-32.5', 'Supervisor comment' => 'w-65', '' => 'w-42.5']">
        @forelse ($entries as $entry)
            <tr>
                <td class="whitespace-nowrap">{{ $entry['date'] }}</td>
                <td>{{ $entry['task'] }}</td>
                <td>{{ $entry['hours'] }}</td>
                <td><x-ui.status-badge :status="$entry['status']" /></td>
                <td>{{ $entry['comment'] }}</td>
                <td>
                    @switch($entry['status'])
                        @case('Returned')
                            <x-ui.button data-modal-open="new-entry">Fix &amp; Resubmit</x-ui.button>
                            @break
                        @case('Pending')
                            <x-ui.button variant="secondary" data-modal-open="new-entry">Edit</x-ui.button>
                            @break
                        @default
                            <x-ui.button variant="secondary" :data-modal-open="'entry-'.$entry['id']">View</x-ui.button>
                    @endswitch
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-fg-secondary">{{ $hasPlacement ? 'No logbook entries match.' : 'No logbook entries yet.' }}</td>
            </tr>
        @endforelse
    </x-ui.table>

    @foreach ($entries as $entry)
        <x-ui.modal :id="'entry-'.$entry['id']" :title="'Logbook · '.$entry['date']" :subtitle="$entry['hours'].' working hours · '.$entry['status']" width="max-w-155">
            <dl class="grid grid-cols-1 gap-4">
                <x-ui.detail label="Tasks / activities">{{ $entry['task'] }}</x-ui.detail>
                <x-ui.detail label="Skills or lessons learned">{{ $entry['lessons'] }}</x-ui.detail>
                <x-ui.detail label="Attachment">{{ $entry['attachment'] ?? 'None' }}</x-ui.detail>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.detail label="Submitted">{{ $entry['submitted'] }}</x-ui.detail>
                    <x-ui.detail label="Verified">{{ $entry['verified'] ?? '—' }}</x-ui.detail>
                </div>
                <x-ui.detail label="Supervisor comment">{{ $entry['comment'] }}</x-ui.detail>
            </dl>
            <div class="flex justify-end">
                <x-ui.button variant="secondary" data-modal-close>Close</x-ui.button>
            </div>
        </x-ui.modal>
    @endforeach

    <x-ui.modal id="new-entry" title="New logbook entry" :subtitle="$placementLabel" width="max-w-155">
        <form method="POST" action="{{ route('student.logbook.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4.5">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form.input name="date" type="date" label="Date" icon="calendar" :value="now()->toDateString()" required />
                <x-form.input name="hours" type="number" step="0.5" min="0.5" max="24" label="Working hours" placeholder="8" required />
            </div>
            <x-form.textarea name="tasks" label="Tasks / activities" placeholder="Describe what you did today…" required />
            <x-form.textarea name="lessons" label="Skills or lessons learned" placeholder="What did you learn?" />
            <x-form.file name="attachment" label="Attachment (optional)" placeholder="Screenshot or document (max 5MB)" />

            <div class="flex justify-end gap-3">
                <x-ui.button type="submit" name="action" value="draft" variant="secondary" formnovalidate>Save Draft</x-ui.button>
                <x-ui.button type="submit" name="action" value="submit">Submit for Verification</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.portal>
