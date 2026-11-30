<?php

namespace App\Services;

use App\Models\AttendanceEntry;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\GradingScale;
use App\Models\MarkEntry;
use App\Models\PrivateFile;
use App\Models\ResultPublication;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class ResultService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly FileStorageService $files,
        private readonly WhatsAppService $whatsapp,
    ) {}

    public function ensureDefaultGradingScale(School $school): GradingScale
    {
        $existing = GradingScale::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_default', true)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        /** @var GradingScale $scale */
        $scale = GradingScale::query()->withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'CBSE Standard 8-Point Scale',
            'is_default' => true,
            'ranges_json' => [
                ['min' => 91, 'max' => 100, 'grade' => 'A1', 'points' => 10],
                ['min' => 81, 'max' => 90.99, 'grade' => 'A2', 'points' => 9],
                ['min' => 71, 'max' => 80.99, 'grade' => 'B1', 'points' => 8],
                ['min' => 61, 'max' => 70.99, 'grade' => 'B2', 'points' => 7],
                ['min' => 51, 'max' => 60.99, 'grade' => 'C1', 'points' => 6],
                ['min' => 41, 'max' => 50.99, 'grade' => 'C2', 'points' => 5],
                ['min' => 33, 'max' => 40.99, 'grade' => 'D', 'points' => 4],
                ['min' => 0, 'max' => 32.99, 'grade' => 'E', 'points' => 0],
            ],
        ]);

        return $scale;
    }

    public function isPublished(int $examId, int $classId): bool
    {
        return ResultPublication::query()
            ->withoutGlobalScopes()
            ->where('exam_id', $examId)
            ->where('school_class_id', $classId)
            ->exists();
    }

    /**
     * @param  array<int, array{marks_obtained?: mixed, theory_marks?: mixed, practical_marks?: mixed, is_absent?: bool, remarks?: string|null}>  $entriesByStudent
     */
    public function saveMarks(
        School $school,
        ExamSubject $examSubject,
        array $entriesByStudent,
        ?int $actorId = null,
    ): void {
        if ($this->isPublished($examSubject->exam_id, $examSubject->school_class_id)) {
            throw new RuntimeException('Results for this class are published. Unpublish before modifying marks.');
        }

        $examSubject->loadMissing('exam.gradingScale');
        $scale = ($examSubject->exam !== null ? $examSubject->exam->gradingScale : null) ?? $this->ensureDefaultGradingScale($school);

        DB::transaction(function () use ($school, $examSubject, $entriesByStudent, $scale, $actorId): void {
            foreach ($entriesByStudent as $studentId => $row) {
                $isAbsent = (bool) ($row['is_absent'] ?? false);
                $theory = isset($row['theory_marks']) && $row['theory_marks'] !== '' ? (float) $row['theory_marks'] : null;
                $practical = isset($row['practical_marks']) && $row['practical_marks'] !== '' ? (float) $row['practical_marks'] : null;

                $obtained = $isAbsent
                    ? 0.0
                    : (isset($row['marks_obtained']) && $row['marks_obtained'] !== ''
                        ? (float) $row['marks_obtained']
                        : (float) (($theory ?? 0.0) + ($practical ?? 0.0)));

                if ($obtained < 0 || $obtained > $examSubject->max_marks) {
                    throw new RuntimeException("Marks [{$obtained}] out of range 0..{$examSubject->max_marks}.");
                }

                $pct = $examSubject->max_marks > 0 ? round(($obtained / $examSubject->max_marks) * 100, 2) : 0.0;
                $graded = $isAbsent ? ['grade' => 'AB', 'points' => 0.0] : $scale->gradeForPercentage($pct);

                MarkEntry::query()->withoutGlobalScopes()->updateOrCreate(
                    [
                        'exam_subject_id' => $examSubject->id,
                        'student_id' => (int) $studentId,
                    ],
                    [
                        'school_id' => $school->id,
                        'theory_marks' => $theory,
                        'practical_marks' => $practical,
                        'marks_obtained' => $obtained,
                        'grade' => $graded['grade'],
                        'grade_points' => $graded['points'],
                        'remarks' => $row['remarks'] ?? null,
                        'is_absent' => $isAbsent,
                        'entered_by_id' => $actorId,
                    ]
                );
            }
        });

        $this->audit->log(
            event: 'exam.marks_entered',
            auditable: $examSubject,
            newValues: ['count' => count($entriesByStudent)],
            schoolId: $school->id,
        );
    }

    public function publishClassResults(School $school, ExamSchedule $exam, SchoolClass $class, int $actorId): int
    {
        $scale = $exam->gradingScale ?? $this->ensureDefaultGradingScale($school);

        $subjects = ExamSubject::query()
            ->withoutGlobalScopes()
            ->where('exam_id', $exam->id)
            ->where('school_class_id', $class->id)
            ->get();

        $students = Student::query()
            ->withoutGlobalScopes()
            ->with('guardians')
            ->where('school_id', $school->id)
            ->where('school_class_id', $class->id)
            ->where('status', 'active')
            ->get();

        $marks = MarkEntry::query()
            ->withoutGlobalScopes()
            ->whereIn('exam_subject_id', $subjects->pluck('id'))
            ->get()
            ->groupBy('student_id');

        $computed = [];
        foreach ($students as $student) {
            $studentMarks = $marks->get($student->id, collect());
            $totalObtained = 0.0;
            $totalMax = 0.0;
            $failedSubjects = 0;

            foreach ($subjects as $sub) {
                /** @var MarkEntry|null $entry */
                $entry = $studentMarks->firstWhere('exam_subject_id', $sub->id);
                $score = $entry !== null ? (float) ($entry->marks_obtained ?? 0) : 0.0;
                $totalObtained += $score;
                $totalMax += $sub->max_marks;

                if ($entry === null || $entry->is_absent || $score < $sub->passing_marks) {
                    $failedSubjects++;
                }
            }

            $pct = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0.0;
            $gradeInfo = $scale->gradeForPercentage($pct);
            $resultStatus = $failedSubjects === 0 ? 'pass' : ($failedSubjects === 1 ? 'compartment' : 'fail');

            $computed[] = [
                'student' => $student,
                'total_obtained' => round($totalObtained, 2),
                'total_max' => round($totalMax, 2),
                'percentage' => $pct,
                'overall_grade' => $gradeInfo['grade'],
                'result_status' => $resultStatus,
            ];
        }

        usort($computed, static fn (array $a, array $b): int => $b['percentage'] <=> $a['percentage']);

        DB::transaction(function () use ($school, $exam, $class, $actorId, &$computed): void {
            ResultPublication::query()->withoutGlobalScopes()->updateOrCreate(
                ['exam_id' => $exam->id, 'school_class_id' => $class->id],
                ['school_id' => $school->id, 'published_by_id' => $actorId, 'published_at' => now()]
            );

            $rank = 0;
            $lastPct = null;
            foreach ($computed as $index => $row) {
                if ($lastPct === null || $row['percentage'] < $lastPct) {
                    $rank = $index + 1;
                    $lastPct = $row['percentage'];
                }

                /** @var ExamResult $res */
                $res = ExamResult::query()->withoutGlobalScopes()->updateOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $row['student']->id],
                    [
                        'school_id' => $school->id,
                        'school_class_id' => $class->id,
                        'total_obtained' => $row['total_obtained'],
                        'total_max' => $row['total_max'],
                        'percentage' => $row['percentage'],
                        'overall_grade' => $row['overall_grade'],
                        'class_rank' => $rank,
                        'result_status' => $row['result_status'],
                    ]
                );

                $computed[$index]['exam_result'] = $res;
            }
        });

        $resultUrl = url('/results');

        foreach ($computed as $row) {
            /** @var ExamResult $res */
            $res = $row['exam_result'];
            $pdf = $this->generateReportCardPdf($school, $res);
            $res->update(['report_card_file_id' => $pdf->id]);

            $guardian = $row['student']->primaryGuardian();
            if ($guardian !== null && ! empty($guardian->phone)) {
                $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'result_published',
                    toPhone: $guardian->phone,
                    recipientName: $guardian->name,
                    variables: [
                        $school->name,
                        $exam->name,
                        $class->displayName(),
                        $resultUrl,
                    ],
                    contextType: ExamResult::class,
                    contextId: $res->id,
                );
            }
        }

        $this->audit->log(
            event: 'exam.results_published',
            auditable: $exam,
            newValues: ['class' => $class->displayName(), 'students' => count($computed)],
            schoolId: $school->id,
        );

        return count($computed);
    }

    public function unpublishClassResults(ExamSchedule $exam, SchoolClass $class): void
    {
        ResultPublication::query()
            ->withoutGlobalScopes()
            ->where('exam_id', $exam->id)
            ->where('school_class_id', $class->id)
            ->delete();

        $this->audit->log(
            event: 'exam.results_unpublished',
            auditable: $exam,
            newValues: ['class_id' => $class->id],
            schoolId: $exam->school_id,
        );
    }

    public function generateReportCardPdf(School $school, ExamResult $result): PrivateFile
    {
        $result->loadMissing(['student.schoolClass', 'exam']);

        $subjects = ExamSubject::query()
            ->withoutGlobalScopes()
            ->with('subject')
            ->where('exam_id', $result->exam_id)
            ->where('school_class_id', $result->school_class_id)
            ->get();

        $marks = MarkEntry::query()
            ->withoutGlobalScopes()
            ->whereIn('exam_subject_id', $subjects->pluck('id'))
            ->where('student_id', $result->student_id)
            ->get()
            ->keyBy('exam_subject_id');

        $attTotal = AttendanceEntry::query()->withoutGlobalScopes()->where('student_id', $result->student_id)->count();
        $attPresent = AttendanceEntry::query()->withoutGlobalScopes()->where('student_id', $result->student_id)->whereIn('status', ['present', 'late'])->count();

        $qrSvg = $this->qrDataUri(url('/results'));

        $html = view('pdf.report-card', [
            'school' => $school,
            'result' => $result,
            'student' => $result->student,
            'exam' => $result->exam,
            'subjects' => $subjects,
            'marks' => $marks,
            'attPresent' => $attPresent,
            'attTotal' => $attTotal,
            'qrDataUri' => $qrSvg,
        ])->render();

        $pdfBytes = Pdf::loadHTML($html)->setPaper('a4')->output();

        return $this->files->storeGeneratedContent(
            contents: $pdfBytes,
            filename: 'report-card-'.$result->student?->admission_no.'-'.$result->exam_id.'.pdf',
            mimeType: 'application/pdf',
            directory: 'report-cards',
            owner: $result,
            schoolId: $school->id,
        );
    }

    public function createBulkZip(School $school, ExamSchedule $exam, SchoolClass $class): string
    {
        $results = ExamResult::query()
            ->withoutGlobalScopes()
            ->with('student')
            ->where('school_id', $school->id)
            ->where('exam_id', $exam->id)
            ->where('school_class_id', $class->id)
            ->get();

        $zipPath = storage_path('app/private/report-cards-'.$school->id.'-'.$exam->id.'-'.$class->id.'.zip');
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to build report cards ZIP archive.');
        }

        foreach ($results as $res) {
            $file = ! empty($res->report_card_file_id)
                ? PrivateFile::query()->withoutGlobalScopes()->find($res->report_card_file_id)
                : $this->generateReportCardPdf($school, $res);

            if ($file !== null && Storage::disk($file->disk)->exists($file->path)) {
                $admNo = $res->student?->admission_no ?: 'student-'.$res->student_id;
                $zip->addFromString(
                    $admNo.'.pdf',
                    Storage::disk($file->disk)->get($file->path) ?? ''
                );
            }
        }

        $zip->close();

        return $zipPath;
    }

    private function qrDataUri(string $payload): string
    {
        $renderer = new ImageRenderer(new RendererStyle(80), new SvgImageBackEnd);
        $writer = new Writer($renderer);
        $svg = $writer->writeString($payload);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
