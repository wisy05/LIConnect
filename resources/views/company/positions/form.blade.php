@php
    $isEditing = $position !== null;
    $title = $isEditing ? 'Edit Internship Position' : 'Create Internship Position';
@endphp

<x-layouts.portal portal="company" :title="$title">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Internship Positions', $isEditing ? $position['title'] : 'New Position']"
        :title="$title"
        description="Describe the role so students can decide whether to apply."
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form method="POST" action="{{ $isEditing ? route('company.positions.update', $position['id']) : route('company.positions.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <x-ui.card title="Position details">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-form.input name="title" label="Position title" placeholder="e.g. Software Engineer Intern" :value="$position['title'] ?? null" class="md:col-span-2" required />
                    <x-form.select name="branch" label="Branch / location" :options="$branches" :value="$position['branch'] ?? $defaultBranch" />
                    <x-form.input name="vacancies" type="number" min="1" label="No. of vacancies" placeholder="2" :value="$position['vacancies'] ?? null" />
                    <x-form.textarea name="description" label="Description" placeholder="Responsibilities and what the intern will learn…" :value="$position['description'] ?? null" class="md:col-span-2" />
                    <x-form.textarea name="requirements" label="Requirements" placeholder="Programme, skills, CGPA…" :value="$position['requirements'] ?? null" class="md:col-span-2" />
                    <x-form.input name="allowance" type="number" min="0" label="Monthly allowance (RM)" placeholder="800" :value="$position['allowance'] ?? null" />
                    <x-form.input name="deadline" type="date" icon="calendar" label="Application deadline" :value="$position['deadline_date'] ?? null" />

                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="mb-1.5 text-body font-semibold text-fg">Internship period</legend>
                        <div class="grid grid-cols-2 gap-3">
                            <x-form.input name="start_date" type="date" icon="calendar" :value="$position['start_date'] ?? null" aria-label="Start date" />
                            <x-form.input name="end_date" type="date" icon="calendar" :value="$position['end_date'] ?? null" aria-label="End date" />
                        </div>
                    </fieldset>
                </div>

                <div class="flex justify-end gap-3">
                    <x-ui.button type="submit" name="action" value="draft" variant="secondary" formnovalidate>Save as Draft</x-ui.button>
                    <x-ui.button type="submit" name="action" value="publish">Publish Position</x-ui.button>
                </div>
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Student preview" subtitle="How it looks in Find Companies">
                <div class="flex items-center gap-3.5">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-h3 font-semibold text-primary">{{ $preview['initials'] }}</span>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <p class="text-h3 font-semibold text-fg">{{ $position['title'] ?? 'Software Engineer Intern' }}</p>
                        <p class="text-small font-medium text-fg-secondary">{{ $preview['company'] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-x-4 gap-y-2 text-small font-medium text-fg-secondary">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="wallet" class="size-4" /> RM {{ $position['allowance'] ?? 800 }} / month</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4" /> {{ $preview['deadline'] }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="size-4" /> {{ trans_choice(':count vacancy|:count vacancies', $position['vacancies'] ?? 2) }}</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach (explode(', ', $position['skills'] ?? 'React, Node.js, SQL') as $skill)
                        <x-ui.badge>{{ $skill }}</x-ui.badge>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.alert tone="info">
                Closed positions are hidden from students but existing applications remain visible to you.
            </x-ui.alert>
        </div>
    </div>
</x-layouts.portal>
