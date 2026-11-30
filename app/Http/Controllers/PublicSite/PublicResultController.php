<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\MarkEntry;
use App\Models\PrivateFile;
use App\Models\ResultPublication;
use App\Models\Student;
use App\Services\FileStorageService;
use App\Services\ResultService;
use App\Support\CaptchaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicResultController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly CaptchaService $captcha,
    ) {}

    public function index(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $publishedExamIds = ResultPublication::query()->pluck('exam_id')->unique();
        $exams = ExamSchedule::query()->whereIn('id', $publishedExamIds)->latest('id')->get();

        return view('public.results', [
            'school' => $school,
            'exams' => $exams,
            'captcha' => $this->captcha->generate('results'),
            'result' => null,
            'marks' => collect(),
        ]);
    }

    public function lookup(Request $request): View|RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        if ($request->filled('website_url')) {
            return redirect()->route('public.results');
        }

        $validated = $request->validate([
            'exam_id' => ['required', 'integer'],
            'identifier' => ['required', 'string', 'max:32'],
            'dob' => ['required', 'date'],
            'captcha' => ['required', 'string'],
        ]);

        if (! $this->captcha->verify('results', $validated['captcha'])) {
            return back()->withInput()->withErrors(['captcha' => __('Incorrect security check answer.')]);
        }

        $identifier = trim($validated['identifier']);

        $student = Student::query()
            ->with('schoolClass')
            ->whereDate('dob', $validated['dob'])
            ->where(static function ($q) use ($identifier): void {
                $q->where('admission_no', $identifier);
                if (ctype_digit($identifier)) {
                    $q->orWhere('roll_no', (int) $identifier);
                }
            })
            ->first();

        $isPublished = $student !== null && ResultPublication::query()
            ->where('exam_id', (int) $validated['exam_id'])
            ->where('school_class_id', (int) $student->school_class_id)
            ->exists();

        /** @var ExamResult|null $result */
        $result = $isPublished
            ? ExamResult::query()
                ->with(['exam', 'student.schoolClass'])
                ->where('exam_id', (int) $validated['exam_id'])
                ->where('student_id', $student->id)
                ->first()
            : null;

        // Enumeration-safe generic message regardless of mismatch or draft status
        if ($result === null) {
            return back()->withInput()->withErrors([
                'identifier' => __('No published result found matching those details.'),
            ]);
        }

        session()->put('verified_public_result_id', $result->id);

        $marks = MarkEntry::query()
            ->with('examSubject.subject')
            ->where('student_id', $student->id)
            ->whereHas('examSubject', static fn ($q) => $q->where('exam_id', $result->exam_id))
            ->get();

        $publishedExamIds = ResultPublication::query()->pluck('exam_id')->unique();

        return view('public.results', [
            'school' => $school,
            'exams' => ExamSchedule::query()->whereIn('id', $publishedExamIds)->latest('id')->get(),
            'captcha' => $this->captcha->generate('results'),
            'result' => $result,
            'marks' => $marks,
        ]);
    }

    public function downloadPdf(ExamResult $result, ResultService $service, FileStorageService $files): StreamedResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null || $result->school_id !== $school->id, 403);

        $user = auth()->user();
        $authorizedSession = session('verified_public_result_id') === $result->id;
        abort_unless($authorizedSession || ($user !== null && $user->school_id === $school->id), 403);

        $file = ! empty($result->report_card_file_id)
            ? PrivateFile::query()->find($result->report_card_file_id)
            : $service->generateReportCardPdf($school, $result);

        abort_if($file === null || ! Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download($file->path, 'report-card-'.$result->student?->admission_no.'.pdf');
    }
}
