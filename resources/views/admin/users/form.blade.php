@php
    $isEditing = $user !== null;
    $title = $isEditing ? 'Edit User' : 'Add User';
@endphp

<x-layouts.portal portal="admin" :title="$title">
    <x-ui.page-header
        :breadcrumbs="['Admin Console', 'User Accounts', $title]"
        :title="$title"
        :description="$isEditing ? 'Update the account details and status.' : 'Create a login account. The user receives an email to set their password.'"
    />

    <form
        method="POST"
        action="{{ $isEditing ? route('admin.users.update', $user['id']) : route('admin.users.store') }}"
        class="max-w-3xl"
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <x-ui.card title="Account details">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-form.input name="name" label="Full name" :value="$user['name'] ?? null" required class="md:col-span-2" />
                <x-form.input name="email" type="email" label="Login email" :value="$user['email'] ?? null" required />
                <x-form.select name="role" label="Role" :options="$roles" :value="$user['role'] ?? 'student'" :disabled="$isEditing" :hint="$isEditing ? 'The role cannot be changed.' : null" />
                <x-form.input name="identifier" label="Matric no." :value="$user['identifier'] ?? null" hint="Required for students." />
                <x-form.select name="faculty" label="Faculty" :options="$faculties" :value="$user['faculty'] ?? $defaultFaculty" :hint="$facultyHint" />
                <x-form.select
                    name="status"
                    label="Status"
                    :options="$statuses"
                    :value="$user['status_value'] ?? 'active'"
                />
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="secondary" :href="route('admin.users.index')">Cancel</x-ui.button>
                <x-ui.button type="submit">{{ $isEditing ? 'Save Changes' : 'Create Account' }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</x-layouts.portal>
