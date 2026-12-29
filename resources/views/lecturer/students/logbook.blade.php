<x-layouts.portal portal="lecturer" :title="'Logbook · '.$student['name']">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'My Students', $student['name'], 'Logbook']"
        title="Logbook"
        :description="$student['name'].' · '.$student['description'].' · Company supervisor: '.$student['supervisor']"
        :back="route('lecturer.students.show', $student['id'])"
        back-label="Back to student"
    />

    <x-ui.tabs :tabs="$tabs" param="status" default="all" />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_460px]">
        <x-ui.table :headers="['Date' => 'w-32', 'Task summary' => '', 'Hrs' => 'w-15', 'Status' => 'w-27.5']">
            @forelse ($entries as $row)
                <tr @class(['[&>td]:bg-primary-soft/50' => $entry && $row['id'] === $entry['id']])>
                    <td>
                        <a href="{{ request()->fullUrlWithQuery(['entry' => $row['id']]) }}" class="flex flex-col hover:text-primary">
                            <span class="whitespace-nowrap font-semibold">{{ $row['date'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $row['week'] }}</span>
                        </a>
                    </td>
                    <td>
                        <span class="line-clamp-2">{{ $row['task'] }}</span>
                        @if ($row['has_comment'])
                            <span class="mt-1 inline-flex items-center gap-1 text-small font-medium text-fg-secondary">
                                <x-icon name="edit" class="size-3.5" /> Supervisor comment
                            </span>
                        @endif
                    </td>
                    <td>{{ $row['hours'] }}</td>
                    <td><x-ui.status-badge :status="$row['status']" /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-10 text-center text-fg-secondary">No logbook entries in this list.</td>
                </tr>
            @endforelse
        </x-ui.table>

        @if ($entry)
            <x-ui.card :title="$entry['title']" :subtitle="$entry['subtitle']">
                <x-slot:actions>
                    <x-ui.status-badge :status="$entry['status']" />
                </x-slot:actions>

                <dl class="grid grid-cols-2 gap-4">
                    <x-ui.detail label="Working hours">{{ $entry['hours'] }} hours</x-ui.detail>
                    <x-ui.detail label="Submitted">{{ $entry['submitted'] }}</x-ui.detail>
                    @if ($entry['verified'])
                        <x-ui.detail label="Verified">{{ $entry['verified'] }}</x-ui.detail>
                    @endif
                    @if ($entry['attachment'])
                        <x-ui.detail label="Attachment" class="break-all">{{ $entry['attachment'] }}</x-ui.detail>
                    @endif
                </dl>

                <div class="flex flex-col gap-1">
                    <p class="text-small font-medium text-fg-secondary">Tasks / activities</p>
                    <p class="text-body whitespace-pre-line text-fg">{{ $entry['details'] }}</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="text-small font-medium text-fg-secondary">Skills learned</p>
                    <p class="text-body whitespace-pre-line text-fg">{{ $entry['skills'] }}</p>
                </div>

                @if ($entry['comment'])
                    <x-ui.alert :tone="$entry['status'] === 'Returned' ? 'danger' : 'info'" :title="'Company supervisor · '.$student['supervisor']">
                        {{ $entry['comment'] }}
                    </x-ui.alert>
                @elseif ($entry['status'] === 'Pending')
                    <p class="text-small text-fg-muted">Waiting for the company supervisor to review this entry.</p>
                @endif
            </x-ui.card>
        @else
            <x-ui.card title="No entry selected" subtitle="The student has not submitted any logbook entries yet." />
        @endif
    </div>
</x-layouts.portal>
