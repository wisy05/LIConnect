{{--
    Applications table shared by COM-01 (compact) and COM-05 (full, with actions).
    Expects $applications; set $compact = true for the dashboard variant.
--}}
@php($compact ??= false)

<x-ui.table :headers="$compact
    ? ['Student' => '', 'Position' => 'w-50', 'Applied' => 'w-30', 'Status' => 'w-32.5']
    : ['Student' => '', 'Position' => 'w-52.5', 'Programme' => 'w-30', 'Applied' => 'w-27.5', 'Status' => 'w-32.5', '' => 'w-42.5']">
    @forelse ($applications as $application)
        <tr>
            <td>
                <div class="flex items-center gap-2">
                    <x-ui.avatar :initials="$application['initials']" />
                    <div class="flex min-w-0 flex-col">
                        <span class="font-semibold">{{ $application['name'] }}</span>
                        <span class="text-small font-medium text-fg-secondary">
                            {{ $compact ? $application['programme'] : $application['matric_no'] }} · CGPA {{ $application['cgpa'] }}
                        </span>
                    </div>
                </div>
            </td>
            <td>{{ $application['position'] }}</td>
            @unless ($compact)
                <td>{{ $application['programme'] }}</td>
            @endunless
            <td class="whitespace-nowrap">{{ $application['applied'] }}</td>
            <td><x-ui.status-badge :status="$application['status']" /></td>
            @unless ($compact)
                <td>
                    <x-ui.button variant="secondary" :href="route('company.applications.show', $application['id'])">Review</x-ui.button>
                </td>
            @endunless
        </tr>
    @empty
        <tr>
            <td colspan="{{ $compact ? 4 : 6 }}" class="py-10 text-center text-fg-secondary">No applications found.</td>
        </tr>
    @endforelse
</x-ui.table>
