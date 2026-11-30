<?php

namespace App\Livewire\Admin\Students;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AdmissionService;
use App\Services\AuditService;
use App\Services\DpdpService;
use App\Services\StudentImportService;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
#[Title('Students & Families')]
class StudentDirectory extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public ?int $filterClassId = null;

    public string $filterStatus = 'active';

    // Create / Edit Student modal
    public ?int $editingId = null;

    public string $full_name = '';

    public string $dob = '';

    public string $gender = 'male';

    public string $blood_group = '';

    public ?int $school_class_id = null;

    public ?int $academic_year_id = null;

    public ?int $roll_no = null;

    public string $guardian_name = '';

    public string $guardian_relation = 'father';

    public string $guardian_phone = '';

    // Import modal
    public ?TemporaryUploadedFile $importFile = null;

    /** @var array{imported: int, skipped: int, errors: list<array{row: int, message: string}>}|null */
    public ?array $importReport = null;

    // Promote modal
    public ?int $promoteFromClassId = null;

    public ?int $promoteToClassId = null;

    public ?int $promoteToYearId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('students.view') === true, 403);

        $year = AcademicYear::query()->where('is_current', true)->first();
        $this->academic_year_id = $year?->id;
        $this->promoteToYearId = $year?->id;
        $this->school_class_id = SchoolClass::query()->orderBy('sort_order')->value('id');
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()?->can('students.manage') === true, 403);
        $this->reset(['editingId', 'full_name', 'dob', 'blood_group', 'roll_no', 'guardian_name', 'guardian_phone']);
        $this->gender = 'male';
        $this->guardian_relation = 'father';
        $this->dispatch('open-modal', name: 'student-form');
    }

    public function editStudent(int $id): void
    {
        abort_unless(auth()->user()?->can('students.manage') === true, 403);
        $student = Student::query()->with('guardians')->findOrFail($id);
        $primary = $student->primaryGuardian();

        $this->editingId = $student->id;
        $this->full_name = $student->full_name;
        $this->dob = $student->dob?->format('Y-m-d') ?? '';
        $this->gender = $student->gender ?: 'male';
        $this->blood_group = (string) ($student->blood_group ?? '');
        $this->school_class_id = $student->school_class_id;
        $this->academic_year_id = $student->academic_year_id;
        $this->roll_no = $student->roll_no;
        $this->guardian_name = $primary !== null ? $primary->name : '';
        $this->guardian_relation = $primary !== null ? $primary->relation : 'father';
        $this->guardian_phone = (string) ($primary?->phone ?: '');

        $this->dispatch('open-modal', name: 'student-form');
    }

    public function saveStudent(TenantContext $tenant, AdmissionService $admissions, AuditService $audit): void
    {
        abort_unless(auth()->user()?->can('students.manage') === true, 403);

        $school = $tenant->school();
        abort_if($school === null, 404);

        $validated = $this->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'dob' => ['nullable', 'date'],
            'gender' => ['required', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:8'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'roll_no' => ['nullable', 'integer', 'min:1', 'max:999'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relation' => ['required', 'in:father,mother,guardian'],
            'guardian_phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        if ($this->editingId !== null) {
            $student = Student::query()->findOrFail($this->editingId);
            $student->update([
                'full_name' => $validated['full_name'],
                'dob' => $validated['dob'] ?: null,
                'gender' => $validated['gender'],
                'blood_group' => $validated['blood_group'] ?: null,
                'school_class_id' => $validated['school_class_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'roll_no' => $validated['roll_no'],
            ]);

            $guardian = $student->guardians()->where('is_primary_contact', true)->first();
            if ($guardian !== null) {
                $guardian->name = $validated['guardian_name'];
                $guardian->relation = $validated['guardian_relation'];
                $guardian->setPhone($validated['guardian_phone']);
                $guardian->save();
            } else {
                $admissions->attachGuardian($student, [
                    'name' => $validated['guardian_name'],
                    'relation' => $validated['guardian_relation'],
                    'phone' => $validated['guardian_phone'],
                ]);
            }

            $audit->log('student.updated', $student, schoolId: $school->id);
        } else {
            $seq = SequenceGenerator::next($school->id, 'student');
            $admNo = SequenceGenerator::format($school->admission_prefix ?: 'STD', $seq, 4);

            $student = Student::query()->create([
                'school_id' => $school->id,
                'academic_year_id' => $validated['academic_year_id'],
                'school_class_id' => $validated['school_class_id'],
                'admission_no' => $admNo,
                'roll_no' => $validated['roll_no'],
                'full_name' => $validated['full_name'],
                'dob' => $validated['dob'] ?: null,
                'gender' => $validated['gender'],
                'blood_group' => $validated['blood_group'] ?: null,
                'status' => 'active',
                'dpdp_consent_at' => now(),
            ]);

            $admissions->attachGuardian($student, [
                'name' => $validated['guardian_name'],
                'relation' => $validated['guardian_relation'],
                'phone' => $validated['guardian_phone'],
            ]);

            $audit->log('student.created', $student, schoolId: $school->id);
        }

        $this->dispatch('close-modal', 'student-form');
        $this->dispatch('notify', message: __('Student profile saved.'), type: 'success');
    }

    public function runImport(TenantContext $tenant, StudentImportService $importer): void
    {
        abort_unless(auth()->user()?->can('students.import') === true, 403);

        $school = $tenant->school();
        $year = AcademicYear::query()->where('is_current', true)->first();
        abort_if($school === null || $year === null, 404);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $rows = $importer->parseUploadedFile($this->importFile->getRealPath());
        $this->importReport = $importer->importRows($school, $year, $rows);
        $this->importFile = null;

        $this->dispatch('notify', message: "Imported {$this->importReport['imported']} students.", type: 'success');
    }

    public function promoteClass(AuditService $audit): void
    {
        abort_unless(auth()->user()?->can('students.manage') === true, 403);

        $validated = $this->validate([
            'promoteFromClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'promoteToClassId' => ['required', 'integer', 'exists:school_classes,id', 'different:promoteFromClassId'],
            'promoteToYearId' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $count = DB::transaction(fn (): int => Student::query()
            ->where('school_class_id', (int) $validated['promoteFromClassId'])
            ->where('status', 'active')
            ->update([
                'school_class_id' => (int) $validated['promoteToClassId'],
                'academic_year_id' => (int) $validated['promoteToYearId'],
            ]));

        $audit->log('students.promoted', newValues: $validated + ['count' => $count]);
        $this->dispatch('close-modal', 'promote-modal');
        $this->dispatch('notify', message: "Promoted {$count} students.", type: 'success');
    }

    public function exportDpdp(int $studentId, DpdpService $dpdp): StreamedResponse
    {
        abort_unless(auth()->user()?->can('students.export_dpdp') === true, 403);

        $student = Student::query()->findOrFail($studentId);
        $package = $dpdp->exportStudentPackage($student);

        return response()->streamDownload(static function () use ($package): void {
            echo json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, "dpdp-export-{$student->admission_no}.json", ['Content-Type' => 'application/json']);
    }

    public function eraseDpdp(int $studentId, DpdpService $dpdp): void
    {
        abort_unless(auth()->user()?->can('students.export_dpdp') === true, 403);

        $student = Student::query()->findOrFail($studentId);
        $dpdp->eraseStudentPii($student, 'Requested by Admin under DPDP Act');
        $this->dispatch('notify', message: __('Student & guardian PII anonymized per DPDP policy.'), type: 'warning');
    }

    public function downloadSampleCsv(): StreamedResponse
    {
        return response()->streamDownload(static function (): void {
            echo "admission_no,full_name,class,section,roll_no,gender,dob,guardian_name,guardian_phone,guardian_relation\n";
            echo ",Aarav Kumar,Class 5,A,1,male,2015-04-12,Rajesh Kumar,+919876543210,father\n";
        }, 'student-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function render(): View
    {
        $query = Student::query()->with(['schoolClass', 'academicYear', 'guardians']);

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('full_name', 'like', $term)
                    ->orWhere('admission_no', 'like', $term);
            });
        }

        if ($this->filterClassId !== null) {
            $query->where('school_class_id', $this->filterClassId);
        }

        if ($this->filterStatus !== 'all') {
            $query->where('status', $this->filterStatus);
        }

        return view('livewire.admin.students.student-directory', [
            'students' => $query->orderBy('admission_no')->paginate(20),
            'classes' => SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get(),
            'years' => AcademicYear::query()->orderByDesc('is_current')->get(),
        ]);
    }
}
