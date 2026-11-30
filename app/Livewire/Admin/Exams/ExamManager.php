<?php

namespace App\Livewire\Admin\Exams;

use App\Models\AcademicYear;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\MarkEntry;
use App\Models\ResultPublication;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('components.layouts.admin')]
#[Title('Exams, Marks & Report Cards')]
class ExamManager extends Component
{
    public string $tab = 'exams';

    // Create Exam Schedule
    public string $examName = '';

    public string $examType = 'sa1';

    public string $startDate = '';

    public string $endDate = '';

    // Add Subject to Exam
    public ?int $selectedExamId = null;

    public ?int $selectedClassId = null;

    public ?int $subjectId = null;

    public float $maxMarks = 100;

    public float $passingMarks = 33;

    // Marks Entry
    public ?int $selectedExamSubjectId = null;

    /** @var array<int, string> */
    public array $marksObtained = [];

    /** @var array<int, bool> */
    public array $absents = [];

    /** @var array<int, string> */
    public array $remarks = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('exams.view') === true, 403);

        $this->startDate = now()->toDateString();
        $this->endDate = now()->addDays(7)->toDateString();
        $this->selectedExamId = ExamSchedule::query()->latest('id')->value('id');
        $this->selectedClassId = SchoolClass::query()->orderBy('sort_order')->value('id');
    }

    public function createExam(TenantContext $tenant, ResultService $results): void
    {
        abort_unless(auth()->user()?->can('exams.manage') === true, 403);
        $school = $tenant->school();
        $year = AcademicYear::query()->where('is_current', true)->first();
        abort_if($school === null || $year === null, 404);

        $validated = $this->validate([
            'examName' => ['required', 'string', 'max:100'],
            'examType' => ['required', 'string', 'max:24'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
        ]);

        $scale = $results->ensureDefaultGradingScale($school);

        $exam = ExamSchedule::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'grading_scale_id' => $scale->id,
            'name' => $validated['examName'],
            'type' => $validated['examType'],
            'start_date' => $validated['startDate'],
            'end_date' => $validated['endDate'],
        ]);

        $this->selectedExamId = $exam->id;
        $this->reset('examName');
        $this->dispatch('notify', message: __('Exam term scheduled.'), type: 'success');
    }

    public function addExamSubject(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('exams.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'selectedExamId' => ['required', 'integer', 'exists:exam_schedules,id'],
            'selectedClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'subjectId' => ['required', 'integer', 'exists:subjects,id'],
            'maxMarks' => ['required', 'numeric', 'min:10', 'max:500'],
            'passingMarks' => ['required', 'numeric', 'min:0'],
        ]);

        $es = ExamSubject::query()->updateOrCreate(
            [
                'exam_id' => $validated['selectedExamId'],
                'school_class_id' => $validated['selectedClassId'],
                'subject_id' => $validated['subjectId'],
            ],
            [
                'school_id' => $schoolId,
                'max_marks' => $validated['maxMarks'],
                'passing_marks' => $validated['passingMarks'],
            ]
        );

        $this->selectedExamSubjectId = $es->id;
        $this->loadMarksGrid();
        $this->dispatch('notify', message: __('Exam subject paper added.'), type: 'success');
    }

    public function loadMarksGrid(): void
    {
        $this->marksObtained = [];
        $this->absents = [];
        $this->remarks = [];

        if ($this->selectedExamSubjectId === null) {
            return;
        }

        $es = ExamSubject::query()->find($this->selectedExamSubjectId);
        if ($es === null) {
            return;
        }

        $students = Student::query()
            ->where('school_class_id', $es->school_class_id)
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->orderBy('full_name')
            ->get();

        $existing = MarkEntry::query()->where('exam_subject_id', $es->id)->get()->keyBy('student_id');

        foreach ($students as $st) {
            /** @var MarkEntry|null $m */
            $m = $existing->get($st->id);
            $this->marksObtained[$st->id] = $m !== null && $m->marks_obtained !== null ? (string) $m->marks_obtained : '';
            $this->absents[$st->id] = $m !== null ? $m->is_absent : false;
            $this->remarks[$st->id] = $m !== null ? (string) ($m->remarks ?? '') : '';
        }
    }

    public function saveMarksGrid(TenantContext $tenant, ResultService $results): void
    {
        abort_unless(auth()->user()?->can('exams.enter_marks') === true, 403);
        $school = $tenant->school();
        abort_if($school === null || $this->selectedExamSubjectId === null, 404);

        $es = ExamSubject::query()->findOrFail($this->selectedExamSubjectId);
        $payload = [];

        foreach ($this->marksObtained as $studentId => $val) {
            $payload[(int) $studentId] = [
                'marks_obtained' => $val !== '' ? (float) $val : 0,
                'is_absent' => (bool) ($this->absents[$studentId] ?? false),
                'remarks' => $this->remarks[$studentId] ?? null,
            ];
        }

        try {
            $results->saveMarks($school, $es, $payload, auth()->id());
            $this->dispatch('notify', message: __('Marks validated and saved.'), type: 'success');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }

    public function publishResults(TenantContext $tenant, ResultService $results): void
    {
        abort_unless(auth()->user()?->can('exams.publish') === true, 403);
        $school = $tenant->school();
        abort_if($school === null || $this->selectedExamId === null || $this->selectedClassId === null, 404);

        $exam = ExamSchedule::query()->findOrFail($this->selectedExamId);
        $class = SchoolClass::query()->findOrFail($this->selectedClassId);

        $count = $results->publishClassResults($school, $exam, $class, (int) auth()->id());
        $this->dispatch('notify', message: "Published results & generated report cards for {$count} students.", type: 'success');
    }

    public function unpublishResults(ResultService $results): void
    {
        abort_unless(auth()->user()?->can('exams.publish') === true, 403);
        if ($this->selectedExamId === null || $this->selectedClassId === null) {
            return;
        }

        $exam = ExamSchedule::query()->findOrFail($this->selectedExamId);
        $class = SchoolClass::query()->findOrFail($this->selectedClassId);
        $results->unpublishClassResults($exam, $class);
        $this->dispatch('notify', message: __('Results moved back to draft for editing.'), type: 'warning');
    }

    public function downloadClassZip(TenantContext $tenant, ResultService $results): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('exams.view') === true, 403);
        $school = $tenant->school();
        abort_if($school === null || $this->selectedExamId === null || $this->selectedClassId === null, 404);

        $exam = ExamSchedule::query()->findOrFail($this->selectedExamId);
        $class = SchoolClass::query()->findOrFail($this->selectedClassId);

        $zipPath = $results->createBulkZip($school, $exam, $class);

        return response()->download($zipPath, "report-cards-{$class->name}-{$class->section}.zip")->deleteFileAfterSend();
    }

    public function render(): View
    {
        $examSubjects = $this->selectedExamId !== null && $this->selectedClassId !== null
            ? ExamSubject::query()->with('subject')->where('exam_id', $this->selectedExamId)->where('school_class_id', $this->selectedClassId)->get()
            : collect();

        $activeEs = $this->selectedExamSubjectId !== null ? ExamSubject::query()->with(['subject', 'schoolClass'])->find($this->selectedExamSubjectId) : null;
        $gridStudents = $activeEs !== null
            ? Student::query()->where('school_class_id', $activeEs->school_class_id)->where('status', 'active')->orderBy('roll_no')->orderBy('full_name')->get()
            : collect();

        $isPublished = $this->selectedExamId !== null && $this->selectedClassId !== null && ResultPublication::query()
            ->where('exam_id', $this->selectedExamId)
            ->where('school_class_id', $this->selectedClassId)
            ->exists();

        return view('livewire.admin.exams.exam-manager', [
            'exams' => ExamSchedule::query()->latest('id')->get(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'subjects' => $this->selectedClassId !== null ? Subject::query()->where('school_class_id', $this->selectedClassId)->get() : collect(),
            'examSubjects' => $examSubjects,
            'activeEs' => $activeEs,
            'gridStudents' => $gridStudents,
            'isPublished' => $isPublished,
            'publishedResults' => ($this->selectedExamId !== null && $this->selectedClassId !== null)
                ? ExamResult::query()->with('student')->where('exam_id', $this->selectedExamId)->where('school_class_id', $this->selectedClassId)->orderBy('class_rank')->get()
                : collect(),
        ]);
    }
}
