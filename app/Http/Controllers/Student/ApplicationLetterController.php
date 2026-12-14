<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreApplicationLetterRequest;
use App\Models\Company;
use App\Models\InternshipPosition;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Support\Lookups;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ApplicationLetterController extends Controller
{
    use ResolvesStudent;

    /**
     * Default "Addressed to" line per letter language.
     *
     * @var array<string, string>
     */
    private const DEFAULT_ADDRESSEE = [
        'en' => 'Human Resources Manager',
        'ms' => 'Pengurus Sumber Manusia',
    ];

    private const DEFAULT_START = '2026-09-01';

    private const DEFAULT_END = '2027-02-14';

    /**
     * STU-08 · Generate Application Letter. The preview follows the form:
     * changing the company, position or language reloads it with the
     * current values in the query string.
     */
    public function create(Request $request): View
    {
        $student = $this->student($request);
        $companies = Company::query()->where('approval_status', 'approved')->orderBy('company_name')->get();
        $company = $companies->firstWhere('company_id', $request->integer('company')) ?? $companies->first();
        $positions = $company?->positions()->acceptingApplications()->orderBy('position_title')->get() ?? collect();
        $position = $positions->firstWhere('position_id', $request->integer('position')) ?? $positions->first();
        $language = array_key_exists((string) $request->query('language'), StoreApplicationLetterRequest::LANGUAGES) ? $request->query('language') : 'en';
        $addressee = trim((string) $request->query('addressee')) ?: self::DEFAULT_ADDRESSEE[$language];

        return view('student.documents.letter', [
            'companies' => $companies->pluck('company_name', 'company_id')->all(),
            'selectedCompany' => $company?->company_id,
            'positions' => $positions->pluck('position_title', 'position_id')->all(),
            'selectedPosition' => $position?->position_id,
            'languages' => StoreApplicationLetterRequest::LANGUAGES,
            'language' => $language,
            ...$this->letterData(
                $student,
                $company,
                $position?->position_title ?? 'Intern',
                $addressee,
                $this->date($request->query('start_date'), self::DEFAULT_START),
                $this->date($request->query('end_date'), self::DEFAULT_END),
                $language,
            ),
        ]);
    }

    /**
     * "Generate PDF": render the letter as a PDF and keep it with the
     * student's documents so it can be attached to applications.
     */
    public function store(StoreApplicationLetterRequest $request): RedirectResponse
    {
        $student = $this->student($request);
        [$company, $position] = $this->companyAndPosition($request);

        $fileName = 'Letter_'.str($company->shortName())->studly().($request->validated('language') === 'ms' ? '_BM' : '').'.pdf';
        $path = "students/{$student->student_id}/documents/".now()->format('YmdHis').'_'.$fileName;
        Storage::put($path, $this->pdf($request, $student, $company, $position)->output());

        StudentDocument::create([
            'student_id' => $student->student_id,
            'document_type' => 'letter',
            'file_name' => $fileName,
            'file_path' => $path,
        ]);

        return redirect()->route('student.documents.index')
            ->with('status', 'Application letter for '.$company->shortName().' generated ('.$fileName.').');
    }

    /**
     * "Download" on the preview: the same PDF without saving it.
     */
    public function download(StoreApplicationLetterRequest $request): Response
    {
        $student = $this->student($request);
        [$company, $position] = $this->companyAndPosition($request);

        return $this->pdf($request, $student, $company, $position)
            ->download('Letter_'.str($company->shortName())->studly().'.pdf');
    }

    /**
     * @return array{0: Company, 1: InternshipPosition}
     */
    private function companyAndPosition(StoreApplicationLetterRequest $request): array
    {
        $company = Company::findOrFail($request->validated('company'));

        return [$company, $company->positions()->findOrFail($request->validated('position'))];
    }

    private function pdf(StoreApplicationLetterRequest $request, Student $student, Company $company, InternshipPosition $position): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('student.documents.files.letter', [
            'language' => $request->validated('language'),
            ...$this->letterData(
                $student,
                $company,
                $position->position_title,
                $request->validated('addressee'),
                CarbonImmutable::parse($request->validated('start_date')),
                CarbonImmutable::parse($request->validated('end_date')),
                $request->validated('language'),
            ),
        ])->setPaper('a4');
    }

    private function date(mixed $value, string $default): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse(is_string($value) && $value !== '' ? $value : $default);
        } catch (Throwable) {
            return CarbonImmutable::parse($default);
        }
    }

    /**
     * @return array{student: array<string, string>, faculty: array<string, string>, company: array<string, string>, letter: array<string, string>}
     */
    private function letterData(Student $student, ?Company $company, string $position, string $addressee, CarbonImmutable $start, CarbonImmutable $end, string $language): array
    {
        $faculty = $student->faculty ?? Lookups::facultyOf($student->programme) ?? 'FTMK';
        $letterNumber = $student->documents()->where('document_type', 'letter')->count() + 1;
        $format = fn (CarbonImmutable $date): string => $date->locale($language)->translatedFormat('d F Y');

        return [
            'student' => ['name' => $student->full_name, 'matric_no' => $student->matric_no],
            'faculty' => ['code' => $faculty, 'name' => Lookups::facultyName($faculty, $language)],
            'company' => ['name' => $company?->company_name ?? '—', 'address' => $company?->address ?? ''],
            'letter' => [
                'reference' => sprintf('UTeM.%s/LI/%s/%s-%02d', $faculty, now()->format('Y'), $student->matric_no, $letterNumber),
                'date' => $format(CarbonImmutable::now()),
                'addressee' => $addressee,
                'position' => $position,
                'programme' => Lookups::programmeName($student->programme, $language),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'period' => $format($start).($language === 'ms' ? ' hingga ' : ' to ').$format($end),
            ],
        ];
    }
}
