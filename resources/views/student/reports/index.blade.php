<x-layouts.portal portal="student" title="Progress Reports">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Progress Reports']"
        title="Progress Reports"
        description="Submit periodic progress reports to your faculty supervisor."
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <x-ui.card title="Submitted reports">
            <x-ui.table :headers="['Report' => '', 'Submitted' => 'w-[105px]', 'Status' => 'w-27.5', 'Lecturer feedback' => 'w-55', '' => 'w-27.5']">
                @foreach ($reports as $report)
                    <tr>
                        <td>
                            <p class="font-semibold">{{ $report['title'] }}</p>
                            <p class="text-small font-medium text-fg-secondary">{{ $report['period'] }}</p>
                        </td>
                        <td>{{ $report['submitted'] }}</td>
                        <td><x-ui.status-badge :status="$report['status']" /></td>
                        <td>{{ $report['feedback'] }}</td>
                        <td>
                            @switch($report['status'])
                                @case('Draft')
                                    <x-ui.button href="#submit-report">Continue</x-ui.button>
                                    @break
                                @case('Closed')
                                    @break
                                @default
                                    <x-ui.button variant="secondary">View</x-ui.button>
                            @endswitch
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        @if ($nextReport)
        <form id="submit-report" method="POST" action="{{ route('student.reports.store') }}" enctype="multipart/form-data" class="scroll-mt-24">
            @csrf

            <x-ui.card :title="'Submit Progress Report '.$nextReport['number']" :subtitle="'Due '.$nextReport['due']">
                <x-form.input name="title" label="Report title" :value="$nextReport['title']" required />
                <x-form.select name="supervisor" label="Faculty supervisor" :options="$supervisors" :value="$selectedSupervisor" required />
                <x-form.file name="file" label="Report file" placeholder="Drag & drop or browse (PDF, max 10MB)" accept="application/pdf" required />
                <x-form.textarea name="notes" label="Notes to lecturer" placeholder="Optional" />

                <div class="flex justify-end">
                    <x-ui.button type="submit">Submit Report</x-ui.button>
                </div>
            </x-ui.card>
        </form>
        @endif
    </div>
</x-layouts.portal>
