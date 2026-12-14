<?php

namespace App\Http\Controllers\Student;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreProgressReportRequest;
use App\Models\ProgressReport;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgressReportController extends Controller
{
    use ResolvesStudent;

    /**
     * STU-10 · Progress Reports: the four report slots of the internship,
     * filled with the reports submitted so far (in order).
     */
    public function index(Request $request): View
    {
        $placement = $this->placement($request);
        $submitted = $placement?->progressReports()->orderBy('report_id')->get()->values() ?? collect();
        $schedule = $placement?->reportSchedule() ?? [];
        $nextIndex = $submitted->count();

        $reports = collect($schedule)->map(function (array $slot, int $index) use ($submitted, $nextIndex): array {
            /** @var ProgressReport|null $report */
            $report = $submitted->get($index);

            return [
                'title' => $report?->report_title ?? $slot['title'],
                'period' => $slot['period'],
                'submitted' => $report?->submitted_date?->format('d M Y') ?? '—',
                'status' => $report?->report_status->label() ?? ($index === $nextIndex ? 'Draft' : 'Closed'),
                'feedback' => $report?->lecturer_feedback ?? ($report || $index === $nextIndex ? '—' : 'Opens '.$slot['opens']->format('d M Y')),
            ];
        })->all();

        $next = $schedule[$nextIndex] ?? null;

        return view('student.reports.index', [
            'reports' => $reports,
            'supervisors' => $placement?->lecturer ? [$placement->lecturer->lecturer_id => $placement->lecturer->full_name] : [],
            'selectedSupervisor' => $placement?->lecturer_id,
            'nextReport' => $next ? [
                'number' => $next['number'],
                'title' => $next['title'].' – '.str($next['period'])->replace(' – ', ' to ')->replace(' (Final)', ''),
                'due' => $next['due']->format('d M Y'),
            ] : null,
        ]);
    }

    public function store(StoreProgressReportRequest $request): RedirectResponse
    {
        $placement = $this->placement($request);

        if (! $placement) {
            return back()->with('error', 'You can submit progress reports once you have an approved placement.');
        }

        DB::transaction(function () use ($request, $placement): void {
            $report = ProgressReport::create([
                'placement_id' => $placement->placement_id,
                'report_title' => $request->validated('title'),
                'file_path' => $request->file('file')->store("reports/{$placement->placement_id}"),
                'student_notes' => $request->validated('notes'),
                'submitted_date' => now(),
                'report_status' => ReportStatus::Submitted,
            ]);

            UserNotification::send(
                $placement->lecturer->user_id,
                $placement->student->full_name.' submitted '.$report->report_title,
                $placement->student->full_name.' submitted a progress report for your review.',
                'report_submitted',
                $report->report_id,
                [
                    'Student' => $placement->student->full_name.' ('.$placement->student->matric_no.')',
                    'Report' => $report->report_title,
                    'Company' => $placement->company->company_name,
                    'Submitted on' => now()->format('d M Y, g:i A'),
                    'Notes from student' => $report->student_notes,
                ],
                route('lecturer.reports.index', ['report' => $report->report_id]),
            );
        });

        return back()->with('status', 'Progress report submitted to your faculty supervisor.');
    }
}
