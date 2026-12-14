<x-layouts.portal portal="student" title="Request Placement Change">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Placement Change', 'New Request']"
        title="Request Placement Change"
        description="Use this form if you need to move to another company or a different branch."
    />

    <x-ui.alert tone="warning" title="Approval required before you move">
        Your placement record will only be updated after approval from your faculty supervisor, the LI administrator and confirmation from the new company / branch.
    </x-ui.alert>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form method="POST" action="{{ route('student.placement-changes.store') }}" enctype="multipart/form-data">
            @csrf

            <x-ui.card title="Change details">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.select name="type" label="Type of change" :options="$types" value="branch" class="md:col-span-2" required />
                    <x-form.select name="company" label="New company" :options="$companies" :value="$selectedCompany" required />
                    <x-form.select name="branch" label="New branch / location" :options="$branches" :value="$selectedBranch" required />
                    <x-form.input name="supervisor" label="New company supervisor (if known)" placeholder="e.g. Encik Rahman" />
                    <x-form.input name="effective_date" type="date" label="Proposed effective date" icon="calendar" required />
                    <x-form.textarea name="justification" label="Justification" placeholder="Explain why the change is needed (e.g. company relocated intern to JB branch)…" class="md:col-span-2" required />
                    <x-form.file name="document" label="Supporting document" placeholder="Letter from company / transfer letter (PDF)" accept="application/pdf" class="md:col-span-2" required />
                </div>

                <div class="flex justify-end gap-3">
                    <x-ui.button type="submit" name="action" value="draft" variant="secondary" formnovalidate>Save Draft</x-ui.button>
                    <x-ui.button type="submit" name="action" value="submit">Submit Request</x-ui.button>
                </div>
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Current placement">
                <x-slot:actions>
                    <x-ui.badge status="info">Ongoing</x-ui.badge>
                </x-slot:actions>

                <div class="flex items-center gap-3.5">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-h3 font-semibold text-primary">{{ $placement['initials'] }}</span>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <p class="text-h3 font-semibold text-fg">{{ $placement['company'] }}</p>
                        <p class="text-small font-medium text-fg-secondary">{{ $placement['branch'] }}</p>
                    </div>
                </div>

                <dl class="flex flex-col gap-3.5">
                    <x-ui.detail label="Position">{{ $placement['position'] }}</x-ui.detail>
                    <x-ui.detail label="Period">{{ $placement['period'] }}</x-ui.detail>
                    <x-ui.detail label="Company supervisor">{{ $placement['company_supervisor'] }}</x-ui.detail>
                    <x-ui.detail label="Faculty supervisor">{{ $placement['faculty_supervisor'] }}</x-ui.detail>
                </dl>
            </x-ui.card>

            <x-ui.card title="Approval flow">
                <x-ui.timeline :items="$flow" />
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
