@php
    use App\Support\EvaluationScore;

    $ratings = old('ratings', $evaluation['ratings']);
    $score = EvaluationScore::score($ratings, count($criteria));
    $title = ($readOnly ? 'Evaluation · ' : 'Evaluate ').$evaluation['name'];
@endphp

<x-layouts.portal portal="supervisor" :title="$title">
    <x-ui.page-header
        :breadcrumbs="['Supervisor Portal', 'Performance Evaluation', $evaluation['name']]"
        :title="$title"
        :description="$evaluation['position'].' · '.$evaluation['period'].' · Faculty supervisor: '.$evaluation['faculty_supervisor']"
    >
        @if ($readOnly)
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="download" data-print>Download PDF</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form method="POST" action="{{ route('supervisor.evaluations.store', $evaluation['id']) }}" data-evaluation-form class="min-w-0">
            @csrf

            <x-ui.card title="Evaluation criteria" subtitle="Rate each criterion from 1 (poor) to 5 (excellent)">
                <fieldset @disabled($readOnly) class="flex flex-col gap-4">
                    <legend class="sr-only">Evaluation criteria</legend>

                    <x-ui.table :headers="['Criteria' => '', '1' => 'w-16 text-center', '2' => 'w-16 text-center', '3' => 'w-16 text-center', '4' => 'w-16 text-center', '5' => 'w-16 text-center']">
                        @foreach ($criteria as $key => $label)
                            <tr>
                                <td>
                                    {{ $label }}
                                    @error("ratings.{$key}")
                                        <p class="text-small font-medium text-danger">{{ $message }}</p>
                                    @enderror
                                </td>
                                @foreach (range(1, EvaluationScore::MAX_RATING) as $rating)
                                    <td class="text-center">
                                        <input
                                            type="radio"
                                            name="ratings[{{ $key }}]"
                                            value="{{ $rating }}"
                                            aria-label="{{ $label }}: {{ $rating }}"
                                            @checked((int) ($ratings[$key] ?? 0) === $rating)
                                            class="size-4 cursor-pointer accent-primary disabled:cursor-default"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </x-ui.table>

                    <x-form.textarea name="strengths" label="Strengths" placeholder="What did the intern do well?" :value="$evaluation['strengths']" />
                    <x-form.textarea name="improvements" label="Areas for improvement" placeholder="Constructive feedback" :value="$evaluation['improvements']" />
                    <x-form.select
                        name="job_offer"
                        label="Would you offer a job to this intern?"
                        placeholder="Select an option"
                        :options="$jobOffers"
                        :value="$evaluation['job_offer']"
                    />
                </fieldset>

                @unless ($readOnly)
                    <div class="flex flex-wrap justify-end gap-3">
                        <x-ui.button type="submit" name="action" value="draft" variant="secondary">Save Draft</x-ui.button>
                        <x-ui.button type="submit" name="action" value="submit">Submit Evaluation</x-ui.button>
                    </div>
                @endunless
            </x-ui.card>
        </form>

        <div class="flex flex-col gap-6">
            <x-ui.card title="Score summary">
                <div class="flex flex-col gap-1">
                    <p class="text-small font-medium text-fg-secondary">Overall performance score</p>
                    <p class="text-display font-extrabold text-primary"><span data-score>{{ $score }}</span> / 100</p>
                    <p class="text-small font-medium text-fg-muted">Calculated from {{ count($criteria) }} criteria</p>
                </div>
                <div data-grade-scale='@json(EvaluationScore::GRADES)' data-criteria-count="{{ count($criteria) }}" data-max-rating="{{ EvaluationScore::MAX_RATING }}">
                    <x-ui.progress label="Grade" :caption="EvaluationScore::grade($score)" :value="$score" tone="success" />
                </div>
            </x-ui.card>

            <x-ui.card title="Intern summary">
                <dl class="flex flex-col gap-3.5">
                    <x-ui.detail label="Logbook verified">{{ $evaluation['logbook_verified'] }}</x-ui.detail>
                    <x-ui.detail label="Attendance">{{ $evaluation['attendance'] }}</x-ui.detail>
                    <x-ui.detail label="Placement status"><x-ui.status-badge :status="$evaluation['placement_status']" /></x-ui.detail>
                </dl>
            </x-ui.card>

            @unless ($readOnly)
                @if ($evaluation['is_open'])
                    <x-ui.alert tone="info" icon="alert">
                        Once submitted, the evaluation is shared with the faculty supervisor and cannot be edited.
                    </x-ui.alert>
                @else
                    <x-ui.alert tone="warning" icon="alert">
                        The final evaluation opens on {{ $evaluation['opens_on'] }}. You can save a draft until then.
                    </x-ui.alert>
                @endif
            @endunless

            @error('action')
                <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
            @enderror
        </div>
    </div>
</x-layouts.portal>
