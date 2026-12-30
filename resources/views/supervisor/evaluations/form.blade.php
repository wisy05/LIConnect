
@php
    use App\Support\EvaluationScore;

    $ratings = old('ratings', $evaluation['ratings'] ?? []);

    $sectionCriteria = [
        'a' => ['a1', 'a2', 'a3', 'a4', 'a5'],
        'b' => ['b1'],
        'c' => ['c1'],
    ];

    $sectionMarks = [
        'a' => 90,
        'b' => 10,
        'c' => 10,
    ];

    $sectionNames = [
        'a' => 'Knowledge, skills and work performance',
        'b' => 'Trainee personality',
        'c' => 'Commitment',
    ];

    $examples = [
        'a1' => [
            'description' => 'Assesses the intern’s understanding of administrative and management concepts and their ability to apply them.',
            'example' => 'Organising documents, preparing reports, managing records and understanding office procedures.',
        ],
        'a2' => [
            'description' => 'Assesses the intern’s technical knowledge and ability to apply skills related to their field of study.',
            'example' => 'Using relevant software, programming, database management, troubleshooting or other technical tasks.',
        ],
        'a3' => [
            'description' => 'Assesses the amount of administrative and management work completed within the given period.',
            'example' => 'Completing assigned documentation, updating records and handling administrative tasks on time.',
        ],
        'a4' => [
            'description' => 'Assesses the amount of technical work completed by the intern.',
            'example' => 'Completing assigned system modules, database tasks, technical reports or troubleshooting activities.',
        ],
        'a5' => [
            'description' => 'Assesses the accuracy, completeness and standard of the intern’s work.',
            'example' => 'Producing accurate reports, well-functioning systems, properly organised data and work with minimal errors.',
        ],
        'b1' => [
            'description' => 'Assesses the intern’s personal qualities, attitude, communication and ability to work with others.',
            'example' => 'Showing responsibility, communicating respectfully, cooperating with colleagues and accepting feedback.',
        ],
        'c1' => [
            'description' => 'Assesses the intern’s dedication, responsibility and willingness to complete assigned duties.',
            'example' => 'Showing punctuality, following instructions, taking initiative and completing tasks with commitment.',
        ],
    ];

   $ratingBands = [
    'a1' => [
        ['label' => 'Unsatisfactory', 'range' => '0–3', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '4–6', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '7–10', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'a2' => [
        ['label' => 'Unsatisfactory', 'range' => '0–6', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '7–13', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '14–20', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'a3' => [
        ['label' => 'Unsatisfactory', 'range' => '0–3', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '4–6', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '7–10', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'a4' => [
        ['label' => 'Unsatisfactory', 'range' => '0–6', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '7–13', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '14–20', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'a5' => [
        ['label' => 'Unsatisfactory', 'range' => '0–10', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '11–20', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '21–30', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'b1' => [
        ['label' => 'Unsatisfactory', 'range' => '0–3', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '4–6', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '7–10', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
    'c1' => [
        ['label' => 'Unsatisfactory', 'range' => '0–3', 'style' => 'background:#FEF0F1;color:#A83240;'],
        ['label' => 'Satisfactory', 'range' => '4–6', 'style' => 'background:#FFF6E5;color:#96600B;'],
        ['label' => 'Very satisfactory', 'range' => '7–10', 'style' => 'background:#E9F8EF;color:#247449;'],
    ],
];

    $sectionTotals = [];

    foreach ($sectionCriteria as $section => $keys) {
        $sectionTotals[$section] = array_sum(
            array_map(fn ($key) => (int) ($ratings[$key] ?? 0), $keys)
        );
    }

    $score = array_sum($sectionTotals);
    $percentage = round(($score / 110) * 100);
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
                <x-ui.button variant="secondary" icon="download" data-print>
                    Download PDF
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($evaluation['is_legacy'] ?? false)

        <x-ui.alert tone="warning" icon="alert">
            This is a historical evaluation using the previous evaluation rubric.
            Its original score is displayed without converting it to the new 110-mark rubric.
        </x-ui.alert>

        <x-ui.card title="Historical evaluation">
            <p class="text-small text-fg-secondary">
                Original score: {{ $evaluation['performance_score'] ?? '—' }} / 100
            </p>

            <div class="mt-4 flex flex-col gap-3">
                @foreach ($evaluation['ratings'] as $key => $value)
                    <div class="flex justify-between gap-4 border-b border-line py-2">
                        <span>{{ ucfirst(str_replace('_', ' ', $key)) }}</span>
                        <span class="font-semibold">{{ $value }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5">
                <p class="font-semibold">Strengths</p>
                <p class="text-small text-fg-secondary">{{ $evaluation['strengths'] ?: '—' }}</p>

                <p class="mt-3 font-semibold">Areas for improvement</p>
                <p class="text-small text-fg-secondary">{{ $evaluation['improvements'] ?: '—' }}</p>

                <p class="mt-3 font-semibold">Overall comments</p>
                <p class="text-small text-fg-secondary">{{ $evaluation['comments'] ?: '—' }}</p>
            </div>
        </x-ui.card>

    @else

        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">

            <form
                method="POST"
                action="{{ route('supervisor.evaluations.store', $evaluation['id']) }}"
                data-evaluation-form
                class="min-w-0"
            >
                @csrf

                <x-ui.card
                    title="Performance evaluation"
                    subtitle="Select the marks that best represent the intern's performance for each criterion."
                >

                    {{-- Part navigation --}}
                    <div class="mb-6 flex flex-wrap gap-2 border-b border-line pb-3" role="tablist">

                        @foreach (['a' => 'Part A', 'b' => 'Part B', 'c' => 'Part C'] as $section => $label)
                            <button
                                type="button"
                                class="evaluation-tab rounded-lg px-4 py-2 text-sm font-semibold transition-colors {{ $section === 'a' ? 'bg-primary text-white' : 'bg-surface-secondary text-fg' }}"
                                data-tab="part-{{ $section }}"
                                role="tab"
                                aria-selected="{{ $section === 'a' ? 'true' : 'false' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach

                    </div>

                    @foreach ($sectionCriteria as $section => $keys)

                        <section
                            data-panel="part-{{ $section }}"
                            role="tabpanel"
                            @if ($section !== 'a') hidden @endif
                        >

                            <div class="mb-5">
                                <h3 class="text-lg font-bold">
                                    Part {{ strtoupper($section) }}: {{ $sectionNames[$section] }}
                                </h3>
                                <p class="text-small text-fg-secondary">
                                    Total: {{ $sectionMarks[$section] }} marks
                                </p>
                            </div>

                            @foreach ($keys as $key)
                                @php
                                    $criterion = $criteria[$key];
                                    $example = $examples[$key];
                                @endphp

                                <div class="mb-6 rounded-xl border border-line p-4">

                                    <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                                        <h4 class="font-semibold">
                                            {{ strtoupper($key) }}. {{ $criterion['label'] }}
                                        </h4>

                                        <span class="rounded-full bg-surface-secondary px-3 py-1 text-xs font-semibold">
                                            Max {{ $criterion['max'] }} marks
                                        </span>
                                    </div>

                                    <p class="mb-2 text-sm text-fg-secondary">
                                        {{ $example['description'] }}
                                    </p>

                                    {{-- Extra spacing before marks --}}
                                 <div style="margin-top:10px;margin-bottom:24px;">
                                        <p style="font-size:14px;line-height:1.7;">
                                            <strong>Example:</strong>
                                            {{ $example['example'] }}
                                        </p>
                                    </div>

                                    <fieldset @disabled($readOnly)>
                                        <legend style="font-size:14px;font-weight:600;margin-bottom:12px;">
                                          Select marks
                                        </legend>

                                        <div class="flex flex-wrap gap-2">
                                            @foreach (range(0, $criterion['max']) as $mark)
                                                <label class="cursor-pointer">
                                                    <input
                                                        type="radio"
                                                        name="ratings[{{ $key }}]"
                                                        value="{{ $mark }}"
                                                        class="peer sr-only"
                                                        @checked((int) ($ratings[$key] ?? -1) === $mark)
                                                    >

                                                    <span class="evaluation-mark flex size-10 items-center justify-center rounded-lg border border-line bg-white text-sm font-semibold text-gray-700 transition-all duration-150 hover:border-blue-400 hover:bg-blue-50 peer-checked:border-blue-700 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:ring-2 peer-checked:ring-blue-200">
                                                        {{ $mark }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>

                                    {{-- Rating band guide --}}
                                   <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:18px;">
                                        @foreach ($ratingBands[$key] as $band)
                                            <span style="{{ $band['style'] }} display:inline-flex;align-items:center;padding:7px 12px;border-radius:6px;font-size:12px;font-weight:500;border:none;">
                                                {{ $band['label'] }}: {{ $band['range'] }}
                                            </span>
                                        @endforeach
                                    </div>

                                    @error("ratings.{$key}")
                                        <p class="mt-2 text-sm text-danger">{{ $message }}</p>
                                    @enderror

                                </div>
                            @endforeach

                            {{-- Overall assessment appears only in Part C --}}
                            @if ($section === 'c')

                                <div class="mt-12 border-t border-line pt-9">
                                    <h3 class="mb-4 text-lg font-bold">
                                        Overall assessment
                                    </h3>

                                    <div class="flex flex-col gap-4">

                                        <x-form.textarea
                                            name="strengths"
                                            label="Strengths"
                                            placeholder="What did the intern do well?"
                                            :value="$evaluation['strengths']"
                                            :disabled="$readOnly"
                                        />

                                        <x-form.textarea
                                            name="improvements"
                                            label="Areas for improvement"
                                            placeholder="What areas should the intern improve?"
                                            :value="$evaluation['improvements']"
                                            :disabled="$readOnly"
                                        />

                                        <x-form.textarea
                                            name="comments"
                                            label="Overall comments"
                                            placeholder="Additional comments about the intern's overall performance."
                                            :value="$evaluation['comments']"
                                            :disabled="$readOnly"
                                        />

                                        <x-form.select
                                            name="job_offer"
                                            label="Would you offer a job to this intern?"
                                            placeholder="Select an option"
                                            :options="$jobOffers"
                                            :value="$evaluation['job_offer']"
                                            :disabled="$readOnly"
                                        />

                                    </div>
                                </div>

                            @endif

                            {{-- Navigation --}}
                            @if (!$readOnly)
                                <div style="margin-top:32px;padding-top:24px;border-top:1px solid #E5E7EB;display:flex;justify-content:flex-end;">

                                    @if ($section === 'a')
                                        <button
                                            type="button"
                                            data-next="part-b"
                                            style="min-width:160px;min-height:42px;padding:10px 22px;white-space:nowrap;flex-shrink:0;"
                                            class="inline-flex items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white shadow-sm transition hover:opacity-90"
                                        >
                                            Next – Part B →
                                        </button>

                                    @elseif ($section === 'b')
                                        <button
                                            type="button"
                                            data-next="part-c"
                                            style="min-width:160px;min-height:42px;padding:10px 22px;white-space:nowrap;flex-shrink:0;"
                                            class="inline-flex items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white shadow-sm transition hover:opacity-90"
                                        >
                                            Next – Part C →
                                        </button>

                                    @elseif ($section === 'c')
                                        <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:center;gap:12px;">
                                            <button
                                                type="submit"
                                                name="action"
                                                value="draft"
                                                style="min-width:120px;min-height:42px;padding:10px 18px;white-space:nowrap;flex-shrink:0;"
                                                class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-800 shadow-sm transition hover:bg-gray-50"
                                            >
                                                Save Draft
                                            </button>

                                            <button
                                                type="submit"
                                                name="action"
                                                value="submit"
                                                style="min-width:170px;min-height:42px;padding:10px 18px;white-space:nowrap;flex-shrink:0;"
                                                class="inline-flex items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white shadow-sm transition hover:opacity-90"
                                            >
                                                Submit Evaluation
                                            </button>
                                        </div>
                                    @endif

                                </div>
                            @endif

                        </section>

                    @endforeach

                </x-ui.card>
            </form>

            {{-- Score summary --}}
            <div class="flex flex-col gap-6">

                <x-ui.card title="Score summary">

    <div style="margin-bottom:22px;">

        <p class="text-sm font-medium text-fg-secondary">
            Automatically calculated from selected rubric scores
        </p>

        <p style="font-size:42px;font-weight:800;color:#2856B8;line-height:1.2;margin-top:16px;">
            <span data-total-score>{{ $score }}</span> / 110
        </p>

        <p style="font-size:14px;color:#7B8492;margin-top:8px;">
            <span data-percentage>{{ $percentage }}</span>% of total marks
        </p>

        {{-- Green progress bar --}}
        <div style="width:100%;height:10px;background:#E9EDF2;border-radius:20px;overflow:hidden;margin-top:16px;">
            <div
                data-progress-bar
                style="height:100%;width:{{ $percentage }}%;background:#168653;border-radius:20px;transition:width .3s ease;"
            ></div>
        </div>

        {{-- Grade badge --}}
        <div style="margin-top:24px;margin-bottom:22px;">
            <span
                data-grade
                style="display:inline-flex;align-items:center;padding:10px 14px;border-radius:8px;background:#E9F8EF;color:#247449;font-size:14px;font-weight:700;"
            >
                ● Grade: {{ EvaluationScore::grade($score) }}
            </span>
        </div>

    </div>

    <div style="border-top:1px solid #E5E7EB;padding-top:20px;display:flex;flex-direction:column;gap:18px;">

        <div class="flex items-center justify-between gap-3">
            <span class="text-sm text-fg-secondary">Part A · Work performance</span>
            <strong class="text-sm">
                <span data-section-score="a">{{ $sectionTotals['a'] }}</span> / 90
            </strong>
        </div>

        <div class="flex items-center justify-between gap-3">
            <span class="text-sm text-fg-secondary">Part B · Personality</span>
            <strong class="text-sm">
                <span data-section-score="b">{{ $sectionTotals['b'] }}</span> / 10
            </strong>
        </div>

        <div class="flex items-center justify-between gap-3">
            <span class="text-sm text-fg-secondary">Part C · Commitment</span>
            <strong class="text-sm">
                <span data-section-score="c">{{ $sectionTotals['c'] }}</span> / 10
            </strong>
        </div>

    </div>

    <div style="border-top:1px solid #E5E7EB;margin-top:22px;padding-top:18px;">

        <div class="flex items-center justify-between">
            <span class="text-sm text-fg-secondary">Criteria scored</span>

            <strong class="text-sm">
                <span data-criteria-count>
                    {{ collect($ratings)->filter(fn ($value) => $value !== null && $value !== '')->count() }}
                </span> / 7
            </strong>
        </div>

        <p class="mt-3 text-xs text-fg-muted">
            Prototype grade bands are illustrative; confirm the final grade thresholds with the faculty before implementation.
        </p>

    </div>

</x-ui.card>

                @unless ($readOnly)
                    @if ($evaluation['is_open'])
                        <x-ui.alert tone="info" icon="alert">
                            Once submitted, the evaluation is shared with the faculty supervisor and cannot be edited.
                        </x-ui.alert>
                    @else
                        <x-ui.alert tone="warning" icon="alert">
                            The final evaluation opens on {{ $evaluation['opens_on'] }}.
                            You can save a draft until then.
                        </x-ui.alert>
                    @endif
                @endunless

                @error('action')
                    <x-ui.alert tone="danger">
                        {{ $message }}
                    </x-ui.alert>
                @enderror

            </div>
        </div>

    @endif

</x-layouts.portal>

@once
<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.querySelector('[data-evaluation-form]');

    if (!form) {
        return;
    }

    const tabs = document.querySelectorAll('.evaluation-tab');
    const panels = document.querySelectorAll('[data-panel]');

    function showPanel(panelName) {

        tabs.forEach(function (tab) {
            const active = tab.dataset.tab === panelName;

            tab.classList.toggle('bg-primary', active);
            tab.classList.toggle('text-white', active);
            tab.classList.toggle('bg-surface-secondary', !active);

            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        panels.forEach(function (panel) {
            panel.hidden = panel.dataset.panel !== panelName;
        });

        const activePanel = document.querySelector(
            '[data-panel="' + panelName + '"]'
        );

        if (activePanel) {
            activePanel.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            showPanel(tab.dataset.tab);
        });
    });

    document.querySelectorAll('[data-next]').forEach(function (button) {
        button.addEventListener('click', function () {
            showPanel(button.dataset.next);
        });
    });

    const sections = {
        a: ['a1', 'a2', 'a3', 'a4', 'a5'],
        b: ['b1'],
        c: ['c1']
    };

    function updateScore() {

        let total = 0;
        let criteriaScored = 0;

        Object.keys(sections).forEach(function (section) {

            let subtotal = 0;

            sections[section].forEach(function (criterion) {

                const selected = form.querySelector(
                    'input[name="ratings[' + criterion + ']"]:checked'
                );

                if (selected) {
                    subtotal += Number(selected.value);
                    criteriaScored++;
                }

            });

            total += subtotal;

            const sectionDisplay = document.querySelector(
                '[data-section-score="' + section + '"]'
            );

            if (sectionDisplay) {
                sectionDisplay.textContent = subtotal;
            }

        });

        const percentage = Math.round((total / 110) * 100);

const totalDisplay = document.querySelector('[data-total-score]');
const percentageDisplay = document.querySelector('[data-percentage]');
const progressBar = document.querySelector('[data-progress-bar]');
const criteriaDisplay = document.querySelector('[data-criteria-count]');

if (totalDisplay) {
    totalDisplay.textContent = total;
}

if (percentageDisplay) {
    percentageDisplay.textContent = percentage;
}

if (progressBar) {
    progressBar.style.width = percentage + '%';
}

if (criteriaDisplay) {
    criteriaDisplay.textContent = criteriaScored;
}

let grade = 'E';

if (percentage >= 90) grade = 'A';
else if (percentage >= 85) grade = 'A-';
else if (percentage >= 80) grade = 'B+';
else if (percentage >= 75) grade = 'B';
else if (percentage >= 70) grade = 'B-';
else if (percentage >= 65) grade = 'C+';
else if (percentage >= 60) grade = 'C';
else if (percentage >= 50) grade = 'D';

const gradeDisplay = document.querySelector('[data-grade]');

if (gradeDisplay) {
    gradeDisplay.textContent = '● Grade: ' + grade;

    if (['A', 'A-', 'B+', 'B'].includes(grade)) {
        gradeDisplay.style.background = '#E9F8EF';
        gradeDisplay.style.color = '#247449';
    } else if (['D', 'E'].includes(grade)) {
        gradeDisplay.style.background = '#FEF0F1';
        gradeDisplay.style.color = '#A83240';
    } else {
        gradeDisplay.style.background = '#FFF6E5';
        gradeDisplay.style.color = '#96600B';
    }
}
    }

    form.addEventListener('change', updateScore);

    // Make selected marks visibly highlighted.
    form.querySelectorAll('input[type="radio"]').forEach(function (radio) {

        radio.addEventListener('change', function () {

            const group = form.querySelectorAll(
                'input[name="' + radio.name + '"]'
            );

            group.forEach(function (item) {
                const mark = item.nextElementSibling;

                if (mark) {
                    mark.classList.toggle('mark-selected', item.checked);
                }
            });

        });

        if (radio.checked && radio.nextElementSibling) {
            radio.nextElementSibling.classList.add('mark-selected');
        }

    });

    // Submission validation. Drafts are allowed to be incomplete.
    form.addEventListener('submit', function (event) {

        const submitter = event.submitter;
        const action = submitter ? submitter.value : '';

        if (action !== 'submit') {
            return;
        }

        const missingCriteria = [];

        Object.keys(sections).forEach(function (section) {

            sections[section].forEach(function (criterion) {

                const selected = form.querySelector(
                    'input[name="ratings[' + criterion + ']"]:checked'
                );

                if (!selected) {
                    missingCriteria.push(criterion);
                }

            });

        });

        const strengths = form.querySelector('[name="strengths"]');
        const improvements = form.querySelector('[name="improvements"]');
        const jobOffer = form.querySelector('[name="job_offer"]');

        const missingFields = [];

        if (!strengths || !strengths.value.trim()) {
            missingFields.push('Strengths');
        }

        if (!improvements || !improvements.value.trim()) {
            missingFields.push('Areas for improvement');
        }

        if (!jobOffer || !jobOffer.value) {
            missingFields.push('Job offer decision');
        }

        if (missingCriteria.length || missingFields.length) {

            event.preventDefault();

            let message = 'Please complete all required parts before submitting your evaluation.\n\n';

            if (missingCriteria.length) {
                message += 'Missing marks: ' + missingCriteria.map(
                    item => item.toUpperCase()
                ).join(', ') + '\n';
            }

            if (missingFields.length) {
                message += 'Missing assessment fields: ' + missingFields.join(', ');
            }

            alert(message);

            if (missingCriteria.some(item => sections.a.includes(item))) {
                showPanel('part-a');
            } else if (missingCriteria.some(item => sections.b.includes(item))) {
                showPanel('part-b');
            } else {
                showPanel('part-c');
            }

        }

    });

    updateScore();

});
</script>

<style>
    /* Clear and obvious selected mark state */
    .evaluation-mark.mark-selected {
        background-color: #2563eb !important;
        border-color: #1d4ed8 !important;
        color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.20);
        transform: translateY(-1px);
    }

    .evaluation-mark {
        cursor: pointer;
    }

    .evaluation-mark:hover {
        border-color: #60a5fa;
        background-color: #eff6ff;
    }

    [data-panel][hidden] {
        display: none !important;
    }
</style>
@endonce
