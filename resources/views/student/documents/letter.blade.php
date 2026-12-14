<x-layouts.portal portal="student" title="Generate Application Letter">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Resume & Letters', 'Generate Letter']"
        title="Generate Application Letter"
        description="Create an official faculty-endorsed letter for a specific company."
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
        <form id="letter-form" method="POST" action="{{ route('student.documents.letter.store') }}">
            @csrf

            <x-ui.card title="Letter details">
                <x-form.select name="company" label="Company" :options="$companies" :value="$selectedCompany" data-letter-preview required />
                <x-form.select name="position" label="Position" :options="$positions" :value="$selectedPosition" :placeholder="$positions === [] ? 'No open positions at this company' : 'Select a position'" data-letter-preview required />
                <x-form.input name="addressee" label="Addressed to" :value="$letter['addressee']" required />

                <fieldset class="flex flex-col gap-1.5">
                    <legend class="mb-1.5 text-body font-semibold text-fg">Internship period</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <x-form.input name="start_date" type="date" icon="calendar" :value="$letter['start']" aria-label="Start date" required />
                        <x-form.input name="end_date" type="date" icon="calendar" :value="$letter['end']" aria-label="End date" required />
                    </div>
                </fieldset>

                <x-form.select name="language" label="Language" :options="$languages" :value="$language" data-letter-preview required />

                <div class="flex justify-end gap-3">
                    <x-ui.button type="submit" variant="secondary" formmethod="GET" :formaction="route('student.documents.letter.create').'#letter-preview'" formnovalidate data-letter-preview-button>Preview</x-ui.button>
                    <x-ui.button type="submit" :disabled="$positions === []">Generate PDF</x-ui.button>
                </div>
            </x-ui.card>
        </form>

        <x-ui.card id="letter-preview" title="Preview" subtitle="Auto-filled from your profile and the selected company" class="scroll-mt-24">
            <x-slot:actions>
                <x-ui.button type="submit" form="letter-form" variant="secondary" icon="download" formmethod="GET" :formaction="route('student.documents.letter.download')" :disabled="$positions === []">Download PDF</x-ui.button>
            </x-slot:actions>

            @include('student.documents.partials.letter-body')
        </x-ui.card>
    </div>
</x-layouts.portal>
