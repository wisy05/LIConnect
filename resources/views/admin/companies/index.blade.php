<x-layouts.portal portal="admin" title="Companies">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'Companies']"
        title="Companies"
        description="All companies registered in LIConnect."
    >
        <x-slot:actions>
            <x-ui.button :href="route('admin.companies.create')">Add Company</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.tabs :tabs="$tabs" param="tab" default="requests" />

    @if ($tab === 'requests')
        <x-ui.alert tone="warning" icon="alert">
            {{ $requestCount }} companies were requested by students. Verify details before they become visible in “Find Companies”.
        </x-ui.alert>
    @endif

    @if ($tab === 'registered')
        <x-ui.table :headers="['Company' => '', 'Industry' => 'w-50', 'Location' => 'w-50', 'Branches' => 'w-27.5', 'Status' => 'w-30']">
            @foreach ($rows as $company)
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <x-ui.avatar :initials="$company['initials']" />
                            <div class="flex min-w-0 flex-col">
                                <span class="font-semibold">{{ $company['name'] }}</span>
                                <span class="text-small font-medium text-fg-secondary">{{ $company['meta'] }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ $company['industry'] }}</td>
                    <td>{{ $company['location'] }}</td>
                    <td>{{ $company['branches'] }}</td>
                    <td><x-ui.status-badge :status="$company['status']" /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @else
        <x-ui.table :headers="['Company' => '', 'Industry' => 'w-42.5', 'Location' => 'w-42.5', 'Requested by' => 'w-45', 'Date' => 'w-27.5', 'Status' => 'w-27.5', '' => 'w-28']">
            @foreach ($rows as $company)
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <x-ui.avatar :initials="$company['initials']" />
                            <div class="flex min-w-0 flex-col">
                                <span class="font-semibold">{{ $company['name'] }}</span>
                                <span class="text-small font-medium text-fg-secondary">{{ $company['meta'] }}</span>
                            </div>
                        </div>
                    </td>
                    <td>{{ $company['industry'] }}</td>
                    <td>{{ $company['location'] }}</td>
                    <td>
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $company['student'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $company['programme'] }}</span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap">{{ $company['date'] }}</td>
                    <td><x-ui.status-badge :status="$company['status']" /></td>
                    <td>
                        <x-ui.button :variant="$tab === 'requests' ? 'primary' : 'secondary'" :href="route('admin.company-requests.show', $company['id'])">
                            {{ $tab === 'requests' ? 'Review' : 'View' }}
                        </x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-layouts.portal>
