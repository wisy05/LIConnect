<x-layouts.portal portal="company" :title="$application['name']">
    <x-ui.page-header
        :breadcrumbs="['Company Portal', 'Applications', str($application['name'])->words(2, '')->value()]"
        :title="$application['name']"
        :description="'Applied for '.$application['position'].' · '.$application['branch'].' · '.$application['applied_full']"
    >
        <x-slot:actions>
            {{-- Quick decisions; the full form on the right adds interview details and feedback. --}}
            <form method="POST" action="{{ route('company.applications.decide', $application['id']) }}">
                @csrf
                <input type="hidden" name="decision" value="reject">
                <x-ui.button type="submit" variant="danger">Reject</x-ui.button>
            </form>
            <form method="POST" action="{{ route('company.applications.decide', $application['id']) }}">
                @csrf
                <input type="hidden" name="decision" value="accept">
                <x-ui.button type="submit" variant="success">Accept</x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.card title="Student information">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-3.5 sm:grid-cols-2">
                    <x-ui.detail label="Matric no.">{{ $application['matric_no'] }}</x-ui.detail>
                    <x-ui.detail label="Programme">{{ $application['programme_name'] }}</x-ui.detail>
                    <x-ui.detail label="Faculty">{{ $application['faculty'] }}</x-ui.detail>
                    <x-ui.detail label="CGPA">{{ $application['cgpa'] }}</x-ui.detail>
                    <x-ui.detail label="Email" class="break-all">{{ $application['email'] }}</x-ui.detail>
                    <x-ui.detail label="Phone">{{ $application['phone'] }}</x-ui.detail>
                    <x-ui.detail label="Internship period">{{ $application['period'] }}</x-ui.detail>
                    <x-ui.detail label="Status">
                        <x-ui.status-badge :status="$application['status']" class="mt-0.5" />
                    </x-ui.detail>
                </dl>
            </x-ui.card>

            <x-ui.card title="Documents">
                <ul class="flex flex-col">
                    @foreach ($application['documents'] as $document)
                        <x-ui.list-item icon="file" tone="danger" :title="$document['name']" :text="$document['meta']">
                            <x-ui.button variant="secondary">Preview</x-ui.button>
                        </x-ui.list-item>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Message from student">
                <p class="text-body text-fg">{{ $application['message'] }}</p>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-6">
            <form method="POST" action="{{ route('company.applications.decide', $application['id']) }}">
                @csrf

                <x-ui.card title="Decision" subtitle="The student is notified immediately">
                    <x-form.select name="decision" label="Decision" :options="$decisions" value="shortlist" required />
                    <x-form.input name="interview_at" type="datetime-local" icon="calendar" label="Interview date & time" hint="Required when the decision is Interview." />
                    <x-form.input name="interview_location" label="Interview venue / meeting link" placeholder="e.g. Level 5, Menara Nexora or https://meet.example.com/abc" hint="Optional. Sent to the student with the interview date." />
                    <x-form.textarea name="feedback" label="Feedback to student" placeholder="Message shown in the student’s application tracker…" />

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Save Decision</x-ui.button>
                    </div>
                </x-ui.card>
            </form>

            <x-ui.card title="Application history">
                <x-ui.timeline :items="$application['history']" />
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
