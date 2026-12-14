<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\LogbookStatus;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Lecturer\Concerns\ResolvesLecturer;
use App\Http\Requests\Lecturer\ReviewProgressReportRequest;
use App\Models\ProgressReport;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

class ProgressReportController extends Controller
{
    use ResolvesLecturer;

    /**
     * Outline every progress report follows (shown as the document preview).
     *
     * @var list<string>
     */
    private const SECTIONS = [
        'Summary of tasks completed',
        'Problems faced & solutions',
        'Skills gained',
        'Plan for the next 4 weeks',
    ];

    /**
     * Report slots of an internship (see Placement::reportSchedule()): number => filter label.
     *
     * @var array<int, string>
     */
    public const REPORT_SLOTS = [
        1 => 'Report 1 · Week 1–4',
        2 => 'Report 2 · Week 5–8',
        3 => 'Report 3 · Week 9–12',
        4 => 'Final report · Week 13+',
    ];

    /**
     * Week range shown next to each report in the lists.
     *
     * @var array<int, string>
     */
    private const SLOT_WEEKS = [1 => 'Week 1–4', 2 => 'Week 5–8', 3 => 'Week 9–12', 4 => 'Week 13+ (final)'];

    /**
     * Decisions a reviewed report can have (status filter).
     *
     * @var array<string, string>
     */
    private const REVIEWED_STATUSES = ['approved' => 'Approved', 'returned' => 'Returned'];

    /**
     * LEC-04 · Progress Report Review (queue + selected report).
     */
    public function index(Request $request): View
    {
        $reports = $this->reports($request)
            ->with(['placement.student.user', 'placement.company', 'placement.branch'])
            ->get();

        // Report number within its placement (1st, 2nd … report submitted), capped at the final slot.
        $numbers = [];
        foreach ($reports->groupBy('placement_id') as $group) {
            foreach ($group->sortBy('report_id')->values() as $index => $report) {
                $numbers[$report->report_id] = min($index + 1, 4);
            }
        }

        $slot = (int) $request->query('slot');
        $status = array_key_exists((string) $request->query('status'), self::REVIEWED_STATUSES) ? $request->query('status') : null;
        $search = mb_strtolower(trim((string) $request->query('q')));

        $filtered = $reports
            ->when($slot > 0, fn ($rows) => $rows->filter(fn (ProgressReport $report): bool => $numbers[$report->report_id] === $slot))
            ->when($search !== '', fn ($rows) => $rows->filter(fn (ProgressReport $report): bool => str_contains(
                mb_strtolower($report->placement->student->full_name.' '.$report->placement->student->matric_no),
                $search,
            )));

        $pending = $filtered->where('report_status', ReportStatus::Submitted)->sortBy('submitted_date')->values();
        $reviewed = $filtered->where('report_status', '!=', ReportStatus::Submitted)
            ->when($status, fn ($rows) => $rows->filter(fn (ProgressReport $report): bool => $report->report_status->value === $status))
            ->sortByDesc(fn (ProgressReport $report) => ($report->reviewed_at ?? $report->submitted_date)?->timestamp)
            ->values();
        $selected = $reports->firstWhere('report_id', (int) $request->query('report')) ?? $pending->first() ?? $reviewed->first();

        return view('lecturer.reports.index', [
            'pending' => $pending->map(fn (ProgressReport $report): array => $this->listItem($report, $numbers[$report->report_id], $report->placement->company->shortName().' · submitted '.$report->submitted_date->format('d M')))->all(),
            'reviewed' => $reviewed->map(fn (ProgressReport $report): array => $this->listItem($report, $numbers[$report->report_id], 'Reviewed '.($report->reviewed_at ?? $report->submitted_date)->format('d M Y')))->all(),
            'report' => $selected ? $this->detail($selected) : null,
            'slots' => self::REPORT_SLOTS,
            'reviewedStatuses' => self::REVIEWED_STATUSES,
            'filters' => array_filter($request->only(['slot', 'status', 'q']), fn ($value): bool => $value !== null && $value !== ''),
            'totalReviewed' => $reports->where('report_status', '!=', ReportStatus::Submitted)->count(),
        ]);
    }

    public function review(ReviewProgressReportRequest $request, int $report): RedirectResponse
    {
        $progressReport = $this->reports($request)
            ->with('placement.student')
            ->findOrFail($report);

        if ($progressReport->report_status !== ReportStatus::Submitted) {
            return $this->alreadyReviewed($progressReport);
        }

        $approved = $request->validated('decision') === 'approve';

        $saved = DB::transaction(function () use ($request, $progressReport, $approved): bool {
            // Only the first of two simultaneous submissions may record the decision.
            $updated = ProgressReport::query()
                ->whereKey($progressReport->report_id)
                ->where('report_status', ReportStatus::Submitted)
                ->update([
                    'report_status' => ($approved ? ReportStatus::Approved : ReportStatus::Returned)->value,
                    'lecturer_feedback' => $request->validated('feedback'),
                    'reviewed_at' => now(),
                ]);

            if ($updated === 0) {
                return false;
            }

            UserNotification::send(
                $progressReport->placement->student->user_id,
                $progressReport->report_title.($approved ? ' approved' : ' returned for revision'),
                $approved ? 'Your faculty supervisor approved your report.' : 'Your faculty supervisor returned your report. Please revise and submit it again.',
                'report_reviewed',
                $progressReport->report_id,
                [
                    'Report' => $progressReport->report_title,
                    'Submitted on' => $progressReport->submitted_date->format('d M Y'),
                    'Decision' => $approved ? 'Approved' : 'Returned for revision',
                    'Reviewed by' => $this->lecturer($request)->full_name,
                    'Reviewed on' => now()->format('d M Y, g:i A'),
                    'Feedback' => $request->validated('feedback'),
                ],
                route('student.reports.index'),
            );

            return true;
        });

        if (! $saved) {
            return $this->alreadyReviewed($progressReport->fresh());
        }

        return redirect()->route('lecturer.reports.index', ['report' => $progressReport->report_id])->with('status', $approved
            ? 'Progress report approved.'
            : 'Progress report returned to the student for revision.');
    }

    /**
     * The report was reviewed already (e.g. the button was clicked twice or the
     * page was out of date): show it with its decision instead of a 404.
     */
    private function alreadyReviewed(ProgressReport $progressReport): RedirectResponse
    {
        return redirect()->route('lecturer.reports.index', ['report' => $progressReport->report_id])
            ->with('error', $progressReport->report_title.' has already been reviewed ('.mb_strtolower($progressReport->report_status->label()).'). No changes were made.');
    }

    /**
     * Progress reports of the lecturer's students.
     *
     * @return Builder<ProgressReport>
     */
    private function reports(Request $request): Builder
    {
        $lecturerId = $this->lecturer($request)->lecturer_id;

        return ProgressReport::query()->whereHas('placement', fn (Builder $query) => $query->where('lecturer_id', $lecturerId));
    }

    /**
     * @return array{id: int, initials: string, title: string, text: string, status: string}
     */
    private function listItem(ProgressReport $report, int $number, string $text): array
    {
        $student = $report->placement->student;

        return [
            'id' => $report->report_id,
            'initials' => $student->user->initials(),
            'title' => $student->full_name.' – '.str($report->report_title)->after('Progress '),
            'text' => self::SLOT_WEEKS[$number].' · '.$text,
            'status' => $report->report_status->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(ProgressReport $report): array
    {
        $placement = $report->placement;
        $number = $placement->progressReports()->where('report_id', '<=', $report->report_id)->count();
        $slot = $placement->reportSchedule()[max(0, min($number, 4) - 1)];
        $periodEnd = $slot['opens']->copy()->addWeeks(4)->subDay();
        $entries = $placement->logbookEntries()
            ->whereBetween('entry_date', [$slot['opens']->toDateString(), $periodEnd->toDateString()])
            ->where('entry_status', '!=', LogbookStatus::Draft)
            ->get();

        return [
            'id' => $report->report_id,
            'heading' => $placement->student->full_name.' · '.$report->report_title.' ('.str($slot['period'])->replace(' – ', '–')->replace(' (Final)', '').')',
            'subtitle' => $placement->company->company_name.', '.($placement->branch?->state ?? '—').' · submitted '.$report->submitted_date->format('d M Y'),
            'status' => $report->report_status->label(),
            'document_title' => $report->report_title,
            'sections' => self::SECTIONS,
            'file' => $this->fileLabel($report->file_path),
            'logbook_verified' => $entries->where('entry_status', LogbookStatus::Verified)->count().' / '.$entries->count().' days',
            'feedback' => $report->lecturer_feedback ?? '—',
        ];
    }

    private function fileLabel(?string $path): string
    {
        if (! $path) {
            return '—';
        }

        return Storage::exists($path)
            ? basename($path).' ('.Number::fileSize(Storage::size($path), precision: 1).')'
            : basename($path);
    }
}
