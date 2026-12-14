<x-layouts.portal portal="student" title="Placement Change">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Placement Change']"
        title="Placement Change"
        description="Track the progress of your placement change requests."
    >
        @if ($hasPlacement)
            <x-slot:actions>
                <x-ui.button :href="route('student.placement-changes.create')">New Request</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @unless ($hasPlacement)
        <x-ui.alert tone="info" icon="alert" title="No placement yet">
            You can request a placement change once your internship placement has been approved.
        </x-ui.alert>
    @endunless

    @if ($changeRequest)
    <x-ui.card :title="'Request #'.$changeRequest['reference']" :subtitle="$changeRequest['summary']">
        <x-slot:actions>
            <x-ui.status-badge :status="$changeRequest['status']" />
        </x-slot:actions>

        <x-ui.stepper :steps="$progress" />
    </x-ui.card>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        <x-ui.card title="Request details">
            <dl class="grid grid-cols-1 gap-x-4 gap-y-3.5 sm:grid-cols-2">
                <x-ui.detail label="From">{{ $changeRequest['from'] }}</x-ui.detail>
                <x-ui.detail label="To">{{ $changeRequest['to'] }}</x-ui.detail>
                <x-ui.detail label="Type">{{ $changeRequest['type'] }}</x-ui.detail>
                <x-ui.detail label="Effective date">{{ $changeRequest['effective'] }}</x-ui.detail>
                <x-ui.detail label="Supporting document">{{ $changeRequest['document'] }}</x-ui.detail>
                <x-ui.detail label="Request status">
                    <x-ui.status-badge :status="$changeRequest['status']" class="mt-0.5" />
                </x-ui.detail>
            </dl>

            <hr class="border-line">

            <div class="flex flex-col gap-4">
                <p class="text-small font-medium text-fg-secondary">Justification</p>
                <p class="text-body text-fg">{{ $changeRequest['justification'] }}</p>
            </div>
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Approval history">
                <x-ui.timeline :items="$history" />
            </x-ui.card>

            <x-ui.card title="Previous requests">
                <ul class="flex flex-col">
                    @foreach ($previous as $previousRequest)
                        <li class="flex items-center gap-3 py-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary-soft text-primary">
                                <x-icon name="repeat" class="size-4.5" />
                            </span>
                            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <p class="text-body font-semibold text-fg">#{{ $previousRequest['reference'] }}</p>
                                <p class="text-small font-medium text-fg-secondary">{{ $previousRequest['summary'] }}</p>
                            </div>
                            <x-ui.status-badge :status="$previousRequest['status']" />
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
    @else
        <x-ui.card title="No placement change requests" :subtitle="$hasPlacement ? 'Use “New Request” if you need to move to another company or branch.' : 'Requests appear here after your placement is approved.'" />
    @endif
</x-layouts.portal>
