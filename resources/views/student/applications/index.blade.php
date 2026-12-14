<x-layouts.portal portal="student" title="My Applications">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'My Applications']"
        title="My Applications"
        description="Track the status of every internship application you have submitted."
    >
        <x-slot:actions>
            <x-ui.button :href="route('student.companies.index')">New Application</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-ui.stat-card :icon="$stat['icon']" :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" />
        @endforeach
    </div>

    <x-ui.tabs :tabs="$tabs" param="status" />

    <x-ui.table :headers="['Company & position' => '', 'Applied date' => 'w-35', 'Documents' => 'w-42.5', 'Status' => 'w-35', 'Company feedback' => 'w-65', '' => 'w-37.5']">
        @forelse ($applications as $application)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$application['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $application['company'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $application['position'] }}</span>
                        </div>
                    </div>
                </td>
                <td class="whitespace-nowrap">{{ $application['applied'] }}</td>
                <td>{{ $application['documents'] }}</td>
                <td><x-ui.status-badge :status="$application['status']" /></td>
                <td>{{ $application['feedback'] }}</td>
                <td>
                    <x-ui.button variant="secondary" :data-modal-open="'application-'.$application['id']">View</x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-10 text-center text-fg-secondary">No applications in this tab yet.</td>
            </tr>
        @endforelse
    </x-ui.table>

    @foreach ($applications as $application)
        <x-ui.modal :id="'application-'.$application['id']" :title="$application['title']" :subtitle="$application['company'].' · '.$application['branch']" width="max-w-155">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.detail label="Status"><x-ui.status-badge :status="$application['status']" class="mt-0.5" /></x-ui.detail>
                <x-ui.detail label="Applied on">{{ $application['applied'] }}</x-ui.detail>
                <x-ui.detail label="Allowance">{{ $application['allowance'] }}</x-ui.detail>
                <x-ui.detail label="Interview">{{ $application['interview'] ?? 'Not scheduled' }}</x-ui.detail>
                @if ($application['interview_location'])
                    <x-ui.detail label="Interview venue / link" class="sm:col-span-2">
                        @if (str_starts_with($application['interview_location'], 'http'))
                            <a href="{{ $application['interview_location'] }}" target="_blank" rel="noopener" class="break-all text-primary hover:underline">{{ $application['interview_location'] }}</a>
                        @else
                            {{ $application['interview_location'] }}
                        @endif
                    </x-ui.detail>
                @endif
                <x-ui.detail label="Resume">
                    @if ($application['resume'])
                        <a href="{{ route('student.documents.show', $application['resume']['id']) }}" target="_blank" rel="noopener" class="text-primary hover:underline">{{ $application['resume']['name'] }}</a>
                    @else
                        —
                    @endif
                </x-ui.detail>
                <x-ui.detail label="Application letter">
                    @if ($application['letter'])
                        <a href="{{ route('student.documents.show', $application['letter']['id']) }}" target="_blank" rel="noopener" class="text-primary hover:underline">{{ $application['letter']['name'] }}</a>
                    @else
                        —
                    @endif
                </x-ui.detail>
            </dl>
            <x-ui.detail label="Your message to the company">{{ $application['message'] }}</x-ui.detail>
            <x-ui.detail label="Company feedback">{{ $application['feedback'] }}</x-ui.detail>

            @if ($application['status'] === 'Accepted')
                <x-ui.alert tone="success" icon="check-circle">
                    The company accepted your application. It will confirm your placement, then the LI administrator approves it.
                </x-ui.alert>
            @endif

            <div class="flex justify-end">
                <x-ui.button variant="secondary" data-modal-close>Close</x-ui.button>
            </div>
        </x-ui.modal>
    @endforeach
</x-layouts.portal>
