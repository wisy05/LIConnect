<x-layouts.portal portal="lecturer" title="Supervision State">
    <x-ui.page-header
        :breadcrumbs="['Lecturer Portal', 'Supervision State']"
        title="Supervision State"
        description="Rank up to three states where you would like to supervise students. The LI admin uses your choices when allocating supervisors."
    >
        <x-slot:actions>
            <x-ui.button type="submit" form="supervision-state-form">Save Preferences</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex min-w-0 flex-col gap-6">
            <form id="supervision-state-form" method="POST" action="{{ route('lecturer.supervision-state.update') }}">
                @csrf
                @method('PUT')

                <x-ui.card title="Your state preferences" subtitle="Leave a choice empty if you have no further preference">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        @foreach (['choice_1' => '1st choice', 'choice_2' => '2nd choice', 'choice_3' => '3rd choice'] as $field => $label)
                            <x-form.select
                                :name="$field"
                                :label="$label"
                                :options="['' => 'No preference'] + $states"
                                :value="$choices[$field]"
                            />
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-2 rounded-md bg-subtle p-3 text-small text-fg-secondary">
                        <span class="font-semibold text-fg">How your choices are used</span>
                        <span>• You supervise students placed in one state only.</span>
                        <span>• Auto-allocate tries every supervisor's 1st choice first, then 2nd choices, then 3rd choices – as long as that state still needs supervisors.</span>
                        <span>• If none of your choices still needs supervisors, you are given a state that is short of supervisors.</span>
                        <span>• Changing your choices does not change a state you have already been assigned.</span>
                    </div>
                </x-ui.card>
            </form>

            <x-ui.card :title="'Students placed per state · '.$faculty" subtitle="Current students and how many supervisors each state needs">
                <x-ui.table :headers="['State' => '', 'Students' => 'w-28', 'Supervisors needed' => 'w-44']">
                    @forelse ($demand as $row)
                        <tr>
                            <td class="font-semibold">{{ $row['state'] }}</td>
                            <td>{{ $row['students'] }}</td>
                            <td>{{ $row['needed'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-fg-secondary">No current students with a placement state yet.</td>
                        </tr>
                    @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>

        <x-ui.card title="Assigned supervision state">
            @if ($assigned)
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-md bg-primary-soft text-primary">
                        <x-icon name="map-pin" class="size-5" />
                    </span>
                    <div class="flex flex-col">
                        <p class="text-h3 font-bold text-fg">{{ $assigned }}</p>
                        <p class="text-small text-fg-secondary">Set by the LI admin</p>
                    </div>
                </div>
            @else
                <x-ui.alert tone="info">Not assigned yet. The LI admin assigns your state when allocating supervisors.</x-ui.alert>
            @endif

            @if ($currentStates !== [])
                <dl class="flex flex-col gap-3 border-t border-line pt-4">
                    @foreach ($currentStates as $state => $count)
                        <x-ui.detail :label="'Current students in '.$state">{{ $count }}</x-ui.detail>
                    @endforeach
                </dl>
            @endif

            @if ($choices['choice_1'])
                <dl class="flex flex-col gap-3 border-t border-line pt-4">
                    @foreach (['choice_1' => '1st choice', 'choice_2' => '2nd choice', 'choice_3' => '3rd choice'] as $field => $label)
                        <x-ui.detail :label="$label">
                            {{ $choices[$field] ?? '—' }}
                            @if ($choices[$field] && $choices[$field] === $assigned)
                                <x-ui.badge status="success" class="ml-1.5">Assigned</x-ui.badge>
                            @endif
                        </x-ui.detail>
                    @endforeach
                </dl>
            @endif
        </x-ui.card>
    </div>
</x-layouts.portal>
