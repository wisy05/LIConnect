<x-layouts.portal portal="lecturer" title="Progress Reports">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Progress Reports']"
        title="Progress Reports"
        :description="trans_choice(':count report is|:count reports are', count($pending)).' waiting for your review.'"
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[400px_minmax(0,1fr)]">
        <div class="flex min-w-0 flex-col gap-6">
            <form method="GET" action="{{ route('lecturer.reports.index') }}" class="flex flex-col gap-3">
                <x-ui.search-input placeholder="Search student name or matric no.…" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.filter-select name="slot" label="All reports / weeks" :options="$slots" />
                    <x-ui.filter-select name="status" label="Any decision" :options="$reviewedStatuses" />
                </div>
                @if ($filters !== [])
                    <a href="{{ route('lecturer.reports.index') }}" class="self-start text-small font-semibold text-primary hover:underline">Clear filters</a>
                @endif
            </form>

            <x-ui.card :title="'To review ('.count($pending).')'">
                @if ($pending === [])
                    <p class="text-body text-fg-secondary">{{ $filters !== [] ? 'No reports to review match these filters.' : 'Nothing waiting for review.' }}</p>
                @else
                    <ul class="-mx-2 flex max-h-80 flex-col overflow-y-auto px-2" data-scroll-active>
                        @foreach ($pending as $item)
                            <x-ui.list-item
                                :initials="$item['initials']"
                                :title="$item['title']"
                                :text="$item['text']"
                                :href="route('lecturer.reports.index', $filters + ['report' => $item['id']])"
                                :active="$item['id'] === ($report['id'] ?? null)"
                            >
                                <x-ui.status-badge :status="$item['status']" />
                            </x-ui.list-item>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card title="Reviewed" :subtitle="count($reviewed) === $totalReviewed ? trans_choice(':count report|:count reports', $totalReviewed).' · newest first' : count($reviewed).' of '.$totalReviewed.' reports match the filters'">
                @if ($reviewed === [])
                    <p class="text-body text-fg-secondary">{{ $filters !== [] ? 'No reviewed reports match these filters.' : 'No reports reviewed yet.' }}</p>
                @else
                    <ul class="-mx-2 flex max-h-[28rem] flex-col overflow-y-auto px-2" data-scroll-active>
                        @foreach ($reviewed as $item)
                            <x-ui.list-item
                                :initials="$item['initials']"
                                :title="$item['title']"
                                :text="$item['text']"
                                :href="route('lecturer.reports.index', $filters + ['report' => $item['id']])"
                                :active="$item['id'] === ($report['id'] ?? null)"
                            >
                                <x-ui.status-badge :status="$item['status']" />
                            </x-ui.list-item>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        @if (! $report)
            <x-ui.card title="No progress reports yet" class="min-w-0">
                <x-ui.alert tone="info" icon="alert">Reports submitted by your students will appear here for review.</x-ui.alert>
            </x-ui.card>
        @else
        <form method="POST" action="{{ route('lecturer.reports.review', $report['id']) }}" class="min-w-0">
            @csrf

            <x-ui.card :title="$report['heading']" :subtitle="$report['subtitle']">
                <x-slot:actions>
                    <x-ui.status-badge :status="$report['status']" />
                    <x-ui.button variant="secondary">Download PDF</x-ui.button>
                </x-slot:actions>

                <div class="flex flex-col gap-3 rounded-md border border-line bg-subtle p-8">
                    <p class="flex items-center gap-2.5 text-body font-semibold text-fg uppercase">
                        <x-icon name="file" class="size-5 text-danger" />
                        {{ $report['document_title'] }}
                    </p>
                    <ol class="flex flex-col gap-3">
                        @foreach ($report['sections'] as $section)
                            <li class="flex flex-col gap-3 text-body text-fg-secondary">
                                {{ $loop->iteration }}. {{ $section }}
                                <span class="h-1 rounded-full bg-line" aria-hidden="true"></span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.detail label="File">{{ $report['file'] }}</x-ui.detail>
                    <x-ui.detail label="Logbook verified this period">{{ $report['logbook_verified'] }}</x-ui.detail>
                </dl>

                @if ($report['status'] === 'Submitted')
                    <x-form.textarea name="feedback" label="Lecturer feedback" placeholder="Write your feedback to the student…" />

                    <div class="flex flex-wrap justify-end gap-3">
                        <x-ui.button type="submit" name="decision" value="return" variant="danger">Return for Revision</x-ui.button>
                        <x-ui.button type="submit" name="decision" value="approve" variant="success">Approve Report</x-ui.button>
                    </div>
                @else
                    <x-ui.detail label="Lecturer feedback">{{ $report['feedback'] }}</x-ui.detail>
                @endif
            </x-ui.card>
        </form>
        @endif
    </div>
</x-layouts.portal>
