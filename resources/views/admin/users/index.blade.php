<x-layouts.portal portal="admin" title="User Accounts">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'User Accounts']"
        title="User Accounts"
        description="Manage login accounts for all LIConnect users."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" data-modal-open="import-users">Import CSV</x-ui.button>
            <x-ui.button :href="route('admin.users.create')">Add User</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.tabs :tabs="$tabs" param="role" />

    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
        <input type="hidden" name="role" value="{{ request('role') }}">
        <x-ui.search-input placeholder="Search name, email or ID…" />
        <x-ui.filter-select name="status" label="All status" :options="$statuses" />
    </form>

    <x-ui.table :headers="['User' => '', 'Role' => 'w-44', 'Email' => 'w-64', 'Created' => 'w-28', 'Status' => 'w-30', '' => 'w-44']">
        @foreach ($users as $user)
            <tr>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.avatar :initials="$user['initials']" />
                        <div class="flex min-w-0 flex-col">
                            <span class="font-semibold">{{ $user['name'] }}</span>
                            <span class="text-small font-medium text-fg-secondary">{{ $user['meta'] }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    <x-ui.badge :status="in_array($user['role'], ['student', 'faculty_supervisor'], true) ? 'info' : 'neutral'">{{ $roles[$user['role']] }}</x-ui.badge>
                </td>
                <td class="break-all">{{ $user['email'] }}</td>
                <td class="whitespace-nowrap">{{ $user['created'] }}</td>
                <td><x-ui.status-badge :status="$user['status']" /></td>
                <td>
                    <div class="flex items-center gap-2">
                        <x-ui.button variant="secondary" :href="route('admin.users.edit', $user['id'])">Edit</x-ui.button>
                        @if ($user['status'] === 'Suspended')
                            <form method="POST" action="{{ route('admin.users.activate', $user['id']) }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost">Activate</x-ui.button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.users.reset-password', $user['id']) }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost" class="whitespace-nowrap">Reset password</x-ui.button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.modal id="import-users" title="Import users from CSV" subtitle="Columns: name, email, role (student / lecturer / admin), matric no. (students) or faculty code e.g. FTKM (lecturers)">
        <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf

            <x-form.file name="file" label="CSV file" placeholder="Choose a .csv file (max 5MB)" accept=".csv,text/csv" />

            <x-ui.alert tone="info" icon="alert">
                Each new account receives an email to set their password.
            </x-ui.alert>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="secondary" data-modal-close>Cancel</x-ui.button>
                <x-ui.button type="submit">Import</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.portal>
