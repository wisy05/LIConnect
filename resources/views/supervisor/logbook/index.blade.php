
<x-layouts.portal portal="supervisor" title="Logbook Verification">

<style>
.lb-page {
    --lb-primary:#2347c5;
    --lb-success:#15803d;
    --lb-danger:#dc2626;
    --lb-line:#e5e8ef;
    --lb-muted:#687386;
    color:#172033;
    font-family:'Plus Jakarta Sans',Arial,sans-serif;
}
.lb-page * { box-sizing:border-box; }
.lb-page .lb-heading { display:flex;justify-content:space-between;align-items:flex-start;gap:15px; }
.lb-page .lb-crumb { font-size:12px;color:var(--lb-muted);margin-bottom:7px; }
.lb-page h1 { font-size:23px;margin:0 0 6px;font-weight:700; }
.lb-page .lb-desc { font-size:13px;color:var(--lb-muted); }
.lb-page .lb-btn {
    display:inline-flex;align-items:center;justify-content:center;gap:6px;
    border:1px solid transparent;border-radius:6px;padding:9px 13px;
    font:600 12px 'Plus Jakarta Sans',Arial,sans-serif;
    cursor:pointer;text-decoration:none;white-space:nowrap;
}
.lb-page .lb-btn:hover { filter:brightness(.95); }
.lb-page .lb-btn-primary { background:var(--lb-primary);color:white; }
.lb-page .lb-btn-success { background:var(--lb-success);color:white; }
.lb-page .lb-btn-danger { background:var(--lb-danger);color:white; }
.lb-page .lb-btn-secondary { background:white;border-color:var(--lb-line);color:#172033; }
.lb-page .lb-tabs {
    display:flex;gap:5px;border-bottom:1px solid var(--lb-line);
    margin-top:24px;
}
.lb-page .lb-tab {
    padding:10px 13px;border:0;background:none;color:var(--lb-muted);
    cursor:pointer;font:600 12px inherit;border-bottom:2px solid transparent;
    text-decoration:none;
}
.lb-page .lb-tab.active { color:var(--lb-primary);border-color:var(--lb-primary); }
.lb-page .lb-layout {
    display:grid;grid-template-columns:minmax(0,1fr) 460px;
    align-items:start;gap:24px;margin-top:20px;
}
.lb-page .lb-filters {
    display:flex;gap:9px;flex-wrap:wrap;margin-bottom:14px;
}
.lb-page .lb-input,.lb-page .lb-select {
    border:1px solid var(--lb-line);border-radius:6px;padding:10px 12px;
    background:white;font:12px inherit;color:#172033;
}
.lb-page .lb-search { flex:1;min-width:180px; }
.lb-page .lb-card {
    background:white;border:1px solid var(--lb-line);
    border-radius:8px;padding:20px;min-width:0;
}
.lb-page .lb-table-wrap { overflow-x:auto; }
.lb-page table { width:100%;border-collapse:collapse;font-size:12px; }
.lb-page th {
    text-align:left;color:var(--lb-muted);font-weight:600;
    background:#fafbfe;padding:12px 10px;border-bottom:1px solid var(--lb-line);
    white-space:nowrap;
}
.lb-page td {
    padding:13px 10px;border-bottom:1px solid var(--lb-line);
    vertical-align:middle;
}
.lb-page tbody tr:last-child td { border-bottom:0; }
.lb-page .lb-entry-row { cursor:pointer;transition:background .15s; }
.lb-page .lb-entry-row:hover { background:#f5f7ff; }
.lb-page .lb-entry-row.selected { background:#f0f4ff; }
.lb-page .lb-person { display:flex;align-items:center;gap:9px;min-width:155px; }
.lb-page .lb-avatar {
    width:32px;height:32px;border-radius:50%;background:#e8edfb;
    color:var(--lb-primary);display:inline-flex;align-items:center;
    justify-content:center;font-weight:700;font-size:11px;flex-shrink:0;
}
.lb-page .lb-person small { display:block;color:var(--lb-muted);margin-top:3px; }
.lb-page .lb-badge {
    display:inline-flex;border-radius:5px;padding:4px 8px;
    font-size:10px;font-weight:700;white-space:nowrap;
}
.lb-page .lb-pending { color:#1d4ed8;background:#edf4ff; }
.lb-page .lb-verified { color:#15803d;background:#eaf7ef; }
.lb-page .lb-returned { color:#c62828;background:#fff0f0; }
.lb-page .lb-detail-head {
    display:flex;align-items:flex-start;justify-content:space-between;
    gap:10px;margin-bottom:16px;
}
.lb-page .lb-detail-head h2 { font-size:16px;margin:0;font-weight:700; }
.lb-page .lb-subtitle { color:var(--lb-muted);font-size:12px;margin-top:5px; }
.lb-page .lb-info-grid {
    display:grid;grid-template-columns:1fr 1fr;gap:15px;margin:18px 0;
}
.lb-page .lb-label { color:var(--lb-muted);font-size:12px;display:block;margin-bottom:4px; }
.lb-page .lb-value { font-size:14px;font-weight:700; }
.lb-page .lb-section { margin-top:17px; }
.lb-page .lb-section p { margin:7px 0 0;line-height:1.6;font-size:14px;white-space:pre-line; }
.lb-page .lb-actions { display:flex;gap:9px;flex-wrap:wrap;margin-top:14px; }
.lb-page .lb-history {
    margin-top:14px;background:#f8f9fc;border:1px solid var(--lb-line);
    padding:14px;border-radius:7px;
}
.lb-page .lb-history[hidden] { display:none; }
.lb-page .lb-history-title { font-size:15px;font-weight:700;margin:0 0 15px; }
.lb-page .lb-history-event {
    border-left:2px solid #dce3f0;padding:0 0 18px 17px;
    margin-left:6px;position:relative;
}
.lb-page .lb-history-event:before {
    content:'';position:absolute;left:-6px;top:2px;width:10px;height:10px;
    border-radius:50%;background:var(--lb-primary);
}
.lb-page .lb-history-event:last-child { padding-bottom:0; }
.lb-page .lb-event-head {
    display:flex;align-items:center;gap:7px;flex-wrap:wrap;
}
.lb-page .lb-event-head strong { font-size:14px; }
.lb-page .lb-version-grid {
    display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px;
}
.lb-page .lb-version {
    background:white;border:1px solid var(--lb-line);
    padding:12px;border-radius:6px;min-width:0;
}
.lb-page .lb-version strong { font-size:12px;color:var(--lb-muted); }
.lb-page .lb-version p {
    font-size:12px;color:var(--lb-muted);margin:10px 0 0;
    line-height:1.5;white-space:pre-line;overflow-wrap:anywhere;
}
.lb-page .lb-comment { margin-top:17px; }
.lb-page .lb-comment label { display:block;font-size:12px;font-weight:600;margin-bottom:7px; }
.lb-page .lb-comment textarea {
    display:block;width:100%;min-height:90px;resize:vertical;
    border:1px solid var(--lb-line);border-radius:6px;padding:11px;
    font:13px 'Plus Jakarta Sans',Arial,sans-serif;
}
.lb-page .lb-decision-actions {
    display:flex;justify-content:flex-end;gap:9px;margin-top:16px;
}
.lb-page .lb-empty { padding:35px 15px;text-align:center;color:var(--lb-muted);font-size:13px; }
@media(max-width:1050px) {
    .lb-page .lb-layout { grid-template-columns:1fr; }
}
@media(max-width:600px) {
    .lb-page .lb-heading { flex-direction:column; }
    .lb-page .lb-version-grid { grid-template-columns:1fr; }
    .lb-page .lb-decision-actions { flex-direction:column; }
    .lb-page .lb-decision-actions .lb-btn { width:100%; }
}
</style>

<div class="lb-page">

    <div class="lb-heading">
        <div>
            <div class="lb-crumb">Supervisor Portal / Logbook Verification</div>
            <h1>Logbook Verification</h1>
            <div class="lb-desc">Review daily entries submitted by your interns.</div>
        </div>

        <button type="submit" form="verify-many-form" class="lb-btn lb-btn-success" data-verify-count>
            Verify Selected
        </button>
    </div>

    <div class="lb-tabs">
        @foreach ($tabs as $key => $label)
            <a class="lb-tab {{ request('status', 'pending') === $key ? 'active' : '' }}"
               href="{{ route('supervisor.logbook.index', array_merge(request()->except('entry'), ['status' => $key])) }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @error('entries')
        <div style="margin-top:12px;color:#dc2626;font-size:13px">{{ $message }}</div>
    @enderror

    <div class="lb-layout">

        {{-- ENTRY LIST --}}
        <div>
            <form method="GET" action="{{ route('supervisor.logbook.index') }}" class="lb-filters">
                <input type="hidden" name="status" value="{{ request('status', 'pending') }}">

                <input class="lb-input lb-search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Search entries…">

                <select class="lb-select" name="intern">
                    <option value="">All interns</option>
                    @foreach ($interns as $id => $name)
                        <option value="{{ $id }}" @selected((string)request('intern') === (string)$id)>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>

                <select class="lb-select" name="period">
                    @foreach ($periods as $value => $label)
                        <option value="{{ $value }}" @selected(request('period', 'all') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <button class="lb-btn lb-btn-secondary" type="submit">Filter</button>
            </form>

            <form id="verify-many-form" method="POST" action="{{ route('supervisor.logbook.verify-many') }}">
                @csrf

                <div class="lb-card" style="padding:0">
                    <div class="lb-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Intern</th>
                                    <th>Date</th>
                                    <th>Task summary</th>
                                    <th>Hrs</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $row)
                                    <tr class="lb-entry-row {{ $entry && $row['id'] === $entry['id'] ? 'selected' : '' }}"
                                        data-entry-url="{{ request()->fullUrlWithQuery(['entry' => $row['id']]) }}"
                                        tabindex="0">
                                        <td>
                                            <div class="lb-person">
                                                @if ($row['status'] === 'Pending')
                                                    <input type="checkbox"
                                                           class="lb-entry-check"
                                                           name="entries[]"
                                                           value="{{ $row['id'] }}"
                                                           aria-label="Select {{ $row['name'] }}">
                                                @endif
                                                <span class="lb-avatar">{{ $row['initials'] }}</span>
                                                <span>
                                                    <b>{{ $row['name'] }}</b>
                                                    <small>{{ $row['week'] }}</small>
                                                </span>
                                            </div>
                                        </td>
                                        <td>{{ $row['date'] }}</td>
                                        <td>{{ $row['task'] }}</td>
                                        <td>{{ $row['hours'] }}</td>
                                        <td>
                                            <span class="lb-badge lb-{{ strtolower($row['status']) }}">
                                                {{ $row['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="lb-empty">No entries in this list.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>

        {{-- ENTRY DETAIL --}}
        <div>
            @if ($entry)
                <form method="POST" action="{{ route('supervisor.logbook.verify', $entry['id']) }}">
                    @csrf

                    <div class="lb-card">

                        <div class="lb-detail-head">
                            <div>
                                <h2>{{ $entry['title'] }}</h2>
                                <div class="lb-subtitle">{{ $entry['subtitle'] }}</div>
                            </div>
                            <span class="lb-badge lb-{{ strtolower($entry['status']) }}">
                                {{ $entry['status'] }}
                            </span>
                        </div>

                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <span class="lb-badge lb-pending">{{ strtoupper($entry['submission_type']) }}</span>
                            <span class="lb-label">Entry #{{ $entry['id'] }}</span>
                        </div>

                        <div class="lb-info-grid">
                            <div>
                                <span class="lb-label">Working hours</span>
                                <strong class="lb-value">{{ $entry['hours'] }} hours</strong>
                            </div>
                            <div>
                                <span class="lb-label">Submitted</span>
                                <strong class="lb-value">{{ $entry['submitted'] }}</strong>
                            </div>
                        </div>

                        <div class="lb-section">
                            <span class="lb-label">Tasks / activities</span>
                            <p>{{ $entry['details'] }}</p>
                        </div>

                        <div class="lb-section">
                            <span class="lb-label">Skills learned</span>
                            <p>{{ $entry['skills'] }}</p>
                        </div>

                        <div class="lb-actions">
                          @if ($entry['attachment'] && !empty($entry['attachment']['path']))
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($entry['attachment']['path']) }}"
                            target="_blank"
                            rel="noopener"
                            class="lb-btn lb-btn-secondary">
                                View Attachment
                            </a>

                        @endif

<button type="button" class="lb-btn lb-btn-secondary" id="history-toggle">
    Submission History
</button>
                        </div>

                        @php
                            $demoHistory = [
                                [
                                    'title' => 'Original submission',
                                    'status' => 'Submitted',
                                    'date' => '24 Dec 2026 · 10:20 AM',
                                    'comment' => 'Initial report: database design and initial testing.',
                                ],
                                [
                                    'title' => 'Returned for correction',
                                    'status' => 'Returned',
                                    'date' => '24 Dec 2026 · 3:40 PM',
                                    'comment' => 'Please provide more details about the testing results.',
                                ],
                                [
                                    'title' => 'Resubmitted version',
                                    'status' => 'Resubmitted',
                                    'date' => '26 Dec 2026 · 9:15 AM',
                                    'comment' => 'Updated testing details and added error documentation.',
                                ],
                            ];
                        @endphp

                        <div id="history-panel" class="lb-history" hidden>
                            <h3 class="lb-history-title">Submission history</h3>

                            @if (empty($entry['history']))
                                <p class="lb-label" style="margin-bottom:15px">
                                    Sample history for UI preview only.
                                </p>
                                @foreach ($demoHistory as $event)
                                    <div class="lb-history-event">
                                        <div class="lb-event-head">
                                            <strong>{{ $event['title'] }}</strong>
                                            <span class="lb-badge lb-{{ strtolower($event['status']) === 'resubmitted' ? 'pending' : strtolower($event['status']) }}">
                                                {{ $event['status'] }}
                                            </span>
                                        </div>
                                        <div class="lb-label" style="margin-top:5px">{{ $event['date'] }}</div>
                                        <p style="font-size:14px;margin:7px 0 0;line-height:1.5">
                                            {{ $event['comment'] }}
                                        </p>
                                    </div>
                                @endforeach
                            @else
                                @foreach ($entry['history'] as $event)
                                    <div class="lb-history-event">
                                        <div class="lb-event-head">
                                            <strong>{{ $event['title'] }}</strong>
                                            <span class="lb-badge lb-{{ strtolower($event['status']) }}">
                                                {{ $event['status'] }}
                                            </span>
                                        </div>
                                        <div class="lb-label" style="margin-top:5px">{{ $event['date'] }}</div>
                                        @if ($event['comment'])
                                            <p style="font-size:14px;margin:7px 0 0;line-height:1.5">
                                                {{ $event['comment'] }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            @endif

                            <div class="lb-version-grid">
                                <div class="lb-version">
                                    <strong>Previous version</strong>
                                    <p>
                                        {{ $entry['history'][count($entry['history'] ?? []) - 1]['comment'] ?? 'Please provide more details about the testing results.' }}
                                    </p>
                                </div>
                                <div class="lb-version">
                                    <strong>Current version</strong>
                                    <p>{{ $entry['details'] }}</p>
                                </div>
                            </div>
                        </div>

                        @if ($entry['can_decide'])
                            <div class="lb-comment">
                                <label for="supervisor-comment">Comment / feedback</label>
                                <textarea id="supervisor-comment"
                                          name="comment"
                                          placeholder="Write feedback to the intern…"></textarea>
                            </div>

                            <div class="lb-decision-actions">
                                <button type="submit" name="decision" value="return" class="lb-btn lb-btn-danger">
                                    Return for Correction
                                </button>
                                <button type="submit" name="decision" value="verify" class="lb-btn lb-btn-success">
                                    Verify Entry
                                </button>
                            </div>
                        @elseif ($entry['comment'])
                            <div class="lb-section">
                                <span class="lb-label">Your comment</span>
                                <p>{{ $entry['comment'] }}</p>
                            </div>
                        @endif

                    </div>
                </form>
            @else
                <div class="lb-card lb-empty">
                    <strong>Nothing selected</strong>
                    <p>Choose an entry from the list to review it.</p>
                </div>
            @endif
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.lb-entry-row').forEach(function (row) {
        function openRow(event) {
            if (event.target.closest('input,button,a,label,select')) return;
            window.location.href = row.dataset.entryUrl;
        }

        row.addEventListener('click', openRow);

        row.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                if (event.target.closest('input,button,a')) return;
                event.preventDefault();
                window.location.href = row.dataset.entryUrl;
            }
        });
    });

    const historyToggle = document.getElementById('history-toggle');
    const historyPanel = document.getElementById('history-panel');

    if (historyToggle && historyPanel) {
        historyToggle.addEventListener('click', function () {
            historyPanel.hidden = !historyPanel.hidden;
        });
    }

    const verifyButton = document.querySelector('[data-verify-count]');
    const checks = document.querySelectorAll('.lb-entry-check');

    function updateCount() {
        if (!verifyButton) return;
        const count = document.querySelectorAll('.lb-entry-check:checked').length;
        verifyButton.textContent = count ? `Verify Selected (${count})` : 'Verify Selected';
    }

    checks.forEach(function (check) {
        check.addEventListener('click', function (event) {
            event.stopPropagation();
        });
        check.addEventListener('change', updateCount);
    });

    updateCount();
});
</script>

</x-layouts.portal>
