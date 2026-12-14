<x-layouts.portal portal="student" title="Resume & Letters">
    <x-ui.page-header
        :breadcrumbs="['Student Portal', 'Resume & Letters']"
        title="Resume & Letters"
        description="Manage the documents you attach to internship applications."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('student.documents.letter.create')">Generate Letter</x-ui.button>
            <x-ui.button href="#upload">Upload Document</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <x-ui.card title="My documents" subtitle="Latest resume is attached by default when applying">
            <x-ui.tabs param="type" :tabs="['all' => 'All', 'resume' => 'Resume', 'letters' => 'Application letters', 'others' => 'Others']" />

            <x-ui.table :headers="['File name' => '', 'Type' => 'w-35', 'Uploaded' => 'w-27.5', '' => 'w-42.5']">
                @forelse ($documents as $document)
                    <tr>
                        <td>
                            <a href="{{ route('student.documents.show', $document['id']) }}" target="_blank" rel="noopener" class="flex items-center gap-2 hover:text-primary hover:underline">
                                <x-icon name="file" :class="'size-4 '.($document['archived'] ? 'text-fg-muted' : 'text-danger')" />
                                {{ $document['name'] }}
                            </a>
                        </td>
                        <td><x-ui.badge :status="$document['tone']">{{ $document['type'] }}</x-ui.badge></td>
                        <td>{{ $document['uploaded'] }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.button variant="secondary" icon="download" :href="route('student.documents.download', $document['id'])">Download</x-ui.button>
                                @if ($document['type'] === 'Resume')
                                    <x-ui.button variant="ghost" href="#upload">Replace</x-ui.button>
                                @endif
                                <form method="POST" action="{{ route('student.documents.destroy', $document['id']) }}" onsubmit="return confirm('Delete {{ addslashes($document['name']) }}? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" class="text-danger hover:bg-danger-soft">Delete</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-10 text-center text-fg-secondary">No documents of this type yet.</td>
                    </tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>

        <div class="flex flex-col gap-6">
            <form id="upload" method="POST" action="{{ route('student.documents.store') }}" enctype="multipart/form-data" class="scroll-mt-24">
                @csrf

                <x-ui.card title="Upload / replace document">
                    <x-form.select name="type" label="Document type" :options="$types" value="resume" />
                    <x-form.file name="file" label="File" accept="application/pdf" required />

                    <x-ui.alert tone="warning">
                        Replacing your resume will not change applications that were already submitted.
                    </x-ui.alert>

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Upload</x-ui.button>
                    </div>
                </x-ui.card>
            </form>

            <x-ui.card title="Resume checklist">
                <ul class="flex flex-col">
                    @foreach ($checklist as $item)
                        <x-ui.activity-item
                            :icon="$item['done'] ? 'check-circle' : 'alert'"
                            :tone="$item['done'] ? 'success' : 'warning'"
                            :title="$item['label']"
                        />
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
</x-layouts.portal>
