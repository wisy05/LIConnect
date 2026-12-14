<x-layouts.portal portal="supervisor" title="Logbook Verification">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Logbook Verification']"
        title="Logbook Verification"
        description="Review daily entries submitted by your interns."
    >
        <x-slot:actions>
            <x-ui.button type="submit" form="verify-many-form" variant="success" data-verify-count>Verify Selected</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.tabs :tabs="$tabs" param="status" default="pending" />

    @error('entries')
        <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
    @enderror

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_460px]">
        <div class="flex min-w-0 flex-col gap-6">
            <form method="GET" action="{{ route('supervisor.logbook.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <x-ui.search-input placeholder="Search entries…" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.filter-select name="intern" label="All interns" :options="$interns" />
                    <x-ui.filter-select name="period" label="All time" :options="$periods" />
                </div>
            </form>

            <form id="verify-many-form" method="POST" action="{{ route('supervisor.logbook.verify-many') }}">
                @csrf

                <x-ui.table :headers="['Intern' => 'w-56', 'Date' => 'w-22', 'Task summary' => '', 'Hrs' => 'w-15', 'Status' => 'w-27.5']">
                    @forelse ($entries as $row)
                        <tr @class(['[&>td]:bg-primary-soft/50' => $entry && $row['id'] === $entry['id']])>
                            <td>
                                <div class="flex items-center gap-2">
                                    @if ($row['status'] === 'Pending')
                                        <input
                                            type="checkbox"
                                            name="entries[]"
                                            value="{{ $row['id'] }}"
                                            aria-label="Select entry from {{ $row['name'] }} on {{ $row['date'] }}"
                                            class="size-4 shrink-0 rounded border-line-strong accent-success"
                                        >
                                    @endif
                                    <x-ui.avatar :initials="$row['initials']" />
                                    <a href="{{ request()->fullUrlWithQuery(['entry' => $row['id']]) }}" class="flex min-w-0 flex-col hover:text-primary">
                                        <span class="whitespace-nowrap font-semibold">{{ $row['name'] }}</span>
                                        <span class="text-small font-medium text-fg-secondary">{{ $row['week'] }}</span>
                                    </a>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">{{ $row['date'] }}</td>
                            <td>{{ $row['task'] }}</td>
                            <td>{{ $row['hours'] }}</td>
                            <td><x-ui.status-badge :status="$row['status']" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-fg-secondary">No entries in this list.</td>
                        </tr>
                    @endforelse
                </x-ui.table>
            </form>
        </div>

        @if ($entry)
            <form method="POST" action="{{ route('supervisor.logbook.verify', $entry['id']) }}">
                @csrf

                <x-ui.card :title="$entry['title']" :subtitle="$entry['subtitle']">
                    <x-slot:actions>
                        <x-ui.status-badge :status="$entry['status']" />
                    </x-slot:actions>

                    <dl class="grid grid-cols-2 gap-4">
                        <x-ui.detail label="Working hours">{{ $entry['hours'] }} hours</x-ui.detail>
                        <x-ui.detail label="Submitted">{{ $entry['submitted'] }}</x-ui.detail>
                    </dl>

                    <div class="flex flex-col gap-1">
                        <p class="text-small font-medium text-fg-secondary">Tasks / activities</p>
                        <p class="text-body text-fg">{{ $entry['details'] }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <p class="text-small font-medium text-fg-secondary">Skills learned</p>
                        <p class="text-body text-fg">{{ $entry['skills'] }}</p>
                    </div>

                    @if ($entry['attachment'])
                        <ul class="flex flex-col">
                            <x-ui.list-item icon="file" :title="$entry['attachment']['name']" :text="$entry['attachment']['meta']">
                                <x-ui.button variant="secondary">View</x-ui.button>
                            </x-ui.list-item>
                        </ul>
                    @endif

                    @if ($entry['can_decide'])
                        <x-form.textarea name="comment" label="Comment / feedback" placeholder="Write feedback to the intern…" />

                        <div class="flex flex-wrap justify-end gap-3">
                            <x-ui.button type="submit" name="decision" value="return" variant="danger">Return for Correction</x-ui.button>
                            <x-ui.button type="submit" name="decision" value="verify" variant="success">Verify Entry</x-ui.button>
                        </div>
                    @elseif ($entry['comment'])
                        <x-ui.detail label="Your comment">{{ $entry['comment'] }}</x-ui.detail>
                    @endif
                </x-ui.card>
            </form>
        @else
            <x-ui.card title="Nothing selected" subtitle="Choose an entry from the list to review it." />
        @endif
    </div>
</x-layouts.portal>
