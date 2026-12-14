<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daily Logbook – {{ $placement->student->full_name }}</title>
    <style>
        @page { margin: 1.6cm 1.4cm; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9pt; line-height: 1.45; color: #0f172a; }
        h1 { font-size: 15pt; margin: 0 0 2pt; }
        .muted { color: #475569; }
        .meta { width: 100%; margin: 10pt 0 12pt; border-collapse: collapse; }
        .meta td { padding: 2pt 8pt 2pt 0; vertical-align: top; }
        .meta td.label { color: #475569; width: 16%; }
        table.entries { width: 100%; border-collapse: collapse; }
        table.entries th { background: #eef2ff; text-align: left; font-size: 8pt; text-transform: uppercase; color: #334155; }
        table.entries th, table.entries td { border: 1px solid #cbd5e1; padding: 5pt 6pt; vertical-align: top; }
        .nowrap { white-space: nowrap; }
        .footer { margin-top: 12pt; }
    </style>
</head>
<body>
    <p class="muted">Faculty of Information and Communication Technology · Universiti Teknikal Malaysia Melaka</p>
    <h1>Industrial Training Daily Logbook</h1>

    <table class="meta">
        <tr>
            <td class="label">Student</td>
            <td>{{ $placement->student->full_name }} ({{ $placement->student->matric_no }})</td>
            <td class="label">Programme</td>
            <td>{{ $placement->student->programme }}</td>
        </tr>
        <tr>
            <td class="label">Company</td>
            <td>{{ $placement->company->company_name }} – {{ $placement->branch?->branch_name ?? '—' }}</td>
            <td class="label">Period</td>
            <td>{{ $placement->start_date->format('d M Y') }} – {{ $placement->end_date->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="label">Company supervisor</td>
            <td>{{ $placement->companySupervisor?->full_name ?? '—' }}</td>
            <td class="label">Faculty supervisor</td>
            <td>{{ $placement->lecturer?->full_name ?? '—' }}</td>
        </tr>
    </table>

    <table class="entries">
        <thead>
            <tr>
                <th style="width: 11%">Date</th>
                <th>Tasks / activities</th>
                <th style="width: 22%">Skills / lessons learned</th>
                <th style="width: 6%">Hours</th>
                <th style="width: 9%">Status</th>
                <th style="width: 18%">Supervisor comment</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td class="nowrap">{{ $entry->entry_date->format('d M Y') }}</td>
                    <td>{{ $entry->tasks_description }}</td>
                    <td>{{ $entry->skills_learned ?? '—' }}</td>
                    <td>{{ (float) $entry->working_hours }}</td>
                    <td>{{ $entry->entry_status->label() }}</td>
                    <td>{{ $entry->sv_comment ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">No logbook entries.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer muted">
        {{ trans_choice(':count entry|:count entries', $entries->count()) }} · {{ $totalHours }} working hours ·
        generated {{ now()->format('d M Y, g:i A') }}
    </p>
</body>
</html>
