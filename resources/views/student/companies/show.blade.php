<x-layouts.portal portal="student" :title="$company['name']">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Find Companies', $company['short_name']]"
        :title="$company['name']"
        :description="$company['industry'].' · '.$company['address']"
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('student.companies.index')">Back</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->hasAny(['position_id', 'resume_id', 'letter_id']))
        <x-ui.alert tone="danger" icon="alert" title="Application not submitted">
            {{ $errors->first('position_id') ?: ($errors->first('resume_id') ?: $errors->first('letter_id')) }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-ui.card id="apply" title="Open internship positions" subtitle="Application deadline shown per position" class="scroll-mt-24">
            <x-ui.table :headers="['Position' => '', 'Branch' => 'w-40', 'Allowance' => 'w-32', 'Deadline' => 'w-30', 'Status' => 'w-25', '' => 'w-30']">
                @foreach ($positions as $position)
                    <tr>
                        <td>
                            <p class="font-semibold">{{ $position['title'] }}</p>
                            <p class="text-small font-medium text-fg-secondary">{{ $position['skills'] }}</p>
                        </td>
                        <td>{{ $position['branch'] }}</td>
                        <td class="whitespace-nowrap">{{ $position['allowance'] }}</td>
                        <td class="whitespace-nowrap">{{ $position['deadline'] }}</td>
                        <td>
                            <x-ui.badge :status="$position['status'] === 'Open' ? 'brand' : 'neutral'">{{ $position['status'] }}</x-ui.badge>
                        </td>
                        <td>
                            @if ($position['already_applied'])
                                <x-ui.button variant="secondary" :href="route('student.applications.index')">Applied</x-ui.button>
                            @elseif ($position['status'] === 'Open')
                                <x-ui.button data-modal-open="apply-{{ $position['id'] }}">Apply</x-ui.button>
                            @else
                                <x-ui.button variant="ghost" disabled>Closed</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.card title="Company information">
            <dl class="flex flex-col gap-3.5">
                <x-ui.detail label="Industry">{{ $company['industry'] }}</x-ui.detail>
                <x-ui.detail label="Address">{{ $company['address'] }}</x-ui.detail>
                <x-ui.detail label="Contact email">
                    <a href="mailto:{{ $company['email'] }}" class="hover:text-primary">{{ $company['email'] }}</a>
                </x-ui.detail>
                <x-ui.detail label="Contact no.">{{ $company['phone'] }}</x-ui.detail>
                <x-ui.detail label="Registration">
                    <x-ui.status-badge :status="$company['status']" class="mt-0.5" />
                </x-ui.detail>
            </dl>
        </x-ui.card>
    </div>

    @foreach ($positions as $position)
        @continue($position['status'] !== 'Open' || $position['already_applied'])

        <x-ui.modal
            :id="'apply-'.$position['id']"
            :title="'Apply for '.$position['title']"
            :subtitle="$company['name'].' · '.$position['branch_full']"
        >
            <form method="POST" action="{{ route('student.applications.store', $company['id']) }}" class="flex flex-col gap-4.5">
                @csrf
                <input type="hidden" name="position_id" value="{{ $position['id'] }}">

                @if ($attachments['resumes'] === [] || $attachments['letters'] === [])
                    <x-ui.alert tone="warning" icon="alert" title="Documents needed">
                        @if ($attachments['resumes'] === [])
                            Upload your resume first.
                        @endif
                        @if ($attachments['letters'] === [])
                            Generate an application letter first.
                        @endif
                        <a href="{{ route('student.documents.index') }}" class="font-semibold text-primary hover:underline">Go to Resume &amp; Letters</a>
                    </x-ui.alert>
                @endif

                <x-form.select name="resume_id" :id="'resume-'.$position['id']" label="Resume" :options="$attachments['resumes']" :placeholder="$attachments['resumes'] === [] ? 'No resume uploaded yet' : 'Select a resume'" required />
                <x-form.select name="letter_id" :id="'letter-'.$position['id']" label="Application letter" :options="$attachments['letters']" :placeholder="$attachments['letters'] === [] ? 'No application letter yet' : 'Select a letter'" required />
                <x-form.textarea name="message" :id="'message-'.$position['id']" label="Message to company (optional)" placeholder="Briefly introduce yourself…" />

                <x-ui.alert tone="info">
                    Your application will be sent to the company HR. You can track the result under “My Applications”.
                </x-ui.alert>

                <div class="flex justify-end gap-3">
                    <x-ui.button variant="secondary" data-modal-close>Cancel</x-ui.button>
                    <x-ui.button type="submit" :disabled="$attachments['resumes'] === [] || $attachments['letters'] === []">Submit Application</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
</x-layouts.portal>
