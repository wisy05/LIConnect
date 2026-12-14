<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\StoreDocumentRequest;
use App\Models\Application;
use App\Models\StudentDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    use ResolvesStudent;

    /**
     * Label + badge tone for each STUDENT_DOCUMENT.document_type.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const TYPE_STYLES = [
        'resume' => ['Resume', 'brand'],
        'letter' => ['Application letter', 'info'],
        'transcript' => ['Transcript', 'neutral'],
        'other' => ['Other', 'neutral'],
        'archived' => ['Archived', 'neutral'],
    ];

    /**
     * STU-07 · Resume & Documents.
     */
    public function index(Request $request): View
    {
        $documents = $this->student($request)->documents()
            ->when($request->query('type'), fn ($query, string $type) => match ($type) {
                'resume' => $query->where('document_type', 'resume'),
                'letters' => $query->where('document_type', 'letter'),
                'others' => $query->whereNotIn('document_type', ['resume', 'letter']),
                default => $query,
            })
            ->latest('uploaded_at')
            ->get();

        return view('student.documents.index', [
            'documents' => $documents->map(fn (StudentDocument $document): array => [
                'id' => $document->document_id,
                'name' => $document->file_name,
                'type' => self::TYPE_STYLES[$document->document_type][0] ?? ucfirst($document->document_type),
                'tone' => self::TYPE_STYLES[$document->document_type][1] ?? 'neutral',
                'uploaded' => $document->uploaded_at->format('d M Y'),
                'archived' => $document->document_type === 'archived',
            ]),
            'types' => StoreDocumentRequest::TYPES,
            'checklist' => [
                ['label' => 'PDF format, under 5MB', 'done' => true],
                ['label' => 'Includes contact details', 'done' => true],
                ['label' => 'Add your LI period (Sep 2026 – Feb 2027)', 'done' => false],
            ],
        ]);
    }

    /**
     * Upload a document. A new resume archives the previous one, so the
     * latest resume is the default attachment when applying.
     */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $student = $this->student($request);
        $file = $request->file('file');
        $type = $request->validated('type');

        DB::transaction(function () use ($student, $file, $type): void {
            if ($type === 'resume') {
                $student->documents()->where('document_type', 'resume')->update(['document_type' => 'archived']);
            }

            StudentDocument::create([
                'student_id' => $student->student_id,
                'document_type' => $type,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $file->store("students/{$student->student_id}/documents"),
            ]);
        });

        return back()->with('status', $file->getClientOriginalName().' uploaded.');
    }

    /**
     * Open one of the student's own files in the browser.
     */
    public function show(Request $request, StudentDocument $document): StreamedResponse|RedirectResponse
    {
        return $this->respond($request, $document, inline: true);
    }

    public function download(Request $request, StudentDocument $document): StreamedResponse|RedirectResponse
    {
        return $this->respond($request, $document, inline: false);
    }

    /**
     * Delete one of the student's documents and its file. Documents attached
     * to a submitted application are kept, so the company can still open them.
     * Deleting the current resume makes the latest archived one (archived
     * documents are always earlier resumes) current again.
     */
    public function destroy(Request $request, StudentDocument $document): RedirectResponse
    {
        $student = $this->student($request);
        abort_unless($document->student_id === $student->student_id, 404);

        $inUse = Application::query()
            ->where(fn ($query) => $query->where('document_id', $document->document_id)->orWhere('letter_id', $document->document_id))
            ->count();

        if ($inUse > 0) {
            return back()->with('error', $document->file_name.' is attached to '.trans_choice(':count application|:count applications', $inUse).' and cannot be deleted.');
        }

        DB::transaction(function () use ($student, $document): void {
            $wasCurrentResume = $document->document_type === 'resume';
            $document->delete();

            if ($wasCurrentResume) {
                $student->documents()->where('document_type', 'archived')
                    ->latest('uploaded_at')
                    ->first()
                    ?->update(['document_type' => 'resume']);
            }
        });

        if ($document->file_path) {
            Storage::delete($document->file_path);
        }

        return back()->with('status', $document->file_name.' deleted.');
    }

    private function respond(Request $request, StudentDocument $document, bool $inline): StreamedResponse|RedirectResponse
    {
        abort_unless($document->student_id === $this->student($request)->student_id, 404);

        if (! $document->file_path || ! Storage::exists($document->file_path)) {
            return redirect()->route('student.documents.index')
                ->with('error', $document->file_name.' is no longer available. Please upload it again.');
        }

        return $inline
            ? Storage::response($document->file_path, $document->file_name, [], 'inline')
            : Storage::download($document->file_path, $document->file_name);
    }
}
