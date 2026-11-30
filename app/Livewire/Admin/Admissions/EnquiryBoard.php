<?php

namespace App\Livewire\Admin\Admissions;

use App\Enums\AdmissionStage;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\Enquiry;
use App\Models\PrivateFile;
use App\Models\SchoolClass;
use App\Services\AdmissionService;
use App\Services\FileStorageService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Admissions & Enquiry CRM')]
class EnquiryBoard extends Component
{
    public string $tab = 'pipeline';

    public string $search = '';

    // Selected Admission for inspect / convert
    public ?int $selectedAdmissionId = null;

    public string $stageRemarks = '';

    public ?int $convertClassId = null;

    public ?int $convertYearId = null;

    // Quick New Application / Enquiry Form
    public string $enqName = '';

    public string $enqClass = '';

    public string $enqPhone = '';

    public string $enqSource = 'walk-in';

    public string $enqNotes = '';

    public string $enqFollowUp = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->can('admissions.view'), 403);

        $currentYear = AcademicYear::query()->where('is_current', true)->first();
        $this->convertYearId = $currentYear?->id;
        $this->convertClassId = SchoolClass::query()->orderBy('sort_order')->value('id');
    }

    public function selectAdmission(int $id): void
    {
        abort_unless(auth()->user()?->can('admissions.view') === true, 403);
        $this->selectedAdmissionId = $id;
        $this->stageRemarks = '';
        $this->dispatch('open-modal', name: 'admission-detail');
    }

    public function updateStage(int $id, string $stage, AdmissionService $admissions): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->can('admissions.update'), 403);

        if (in_array($stage, ['approved', 'rejected'], true)) {
            abort_unless($user->can('admissions.approve'), 403);
        }

        $admission = Admission::query()->findOrFail($id);
        $admissions->advanceStage($admission, $stage, $this->stageRemarks !== '' ? $this->stageRemarks : null);
        $this->stageRemarks = '';
        $this->dispatch('notify', message: __('Application stage updated and WhatsApp status queued.'), type: 'success');
    }

    public function convertToStudent(int $id, AdmissionService $admissions): void
    {
        abort_unless(auth()->user()?->can('admissions.convert') === true, 403);

        $validated = $this->validate([
            'convertClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'convertYearId' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $admission = Admission::query()->findOrFail($id);
        $student = $admissions->convertToStudent(
            $admission,
            (int) $validated['convertClassId'],
            (int) $validated['convertYearId'],
        );

        $this->selectedAdmissionId = null;
        $this->dispatch('close-modal', 'admission-detail');
        $this->dispatch('notify', message: "Converted to Student {$student->admission_no}.", type: 'success');
    }

    public function createEnquiry(): void
    {
        abort_unless(auth()->user()?->can('admissions.create') === true, 403);

        $validated = $this->validate([
            'enqName' => ['required', 'string', 'max:150'],
            'enqClass' => ['required', 'string', 'max:50'],
            'enqPhone' => ['required', 'string', 'min:8', 'max:20'],
            'enqSource' => ['required', 'string', 'max:50'],
            'enqNotes' => ['nullable', 'string', 'max:1000'],
            'enqFollowUp' => ['nullable', 'date'],
        ]);

        $schoolId = app(TenantContext::class)->id();
        abort_if($schoolId === null, 403);

        $enquiry = new Enquiry([
            'school_id' => $schoolId,
            'applicant_name' => $validated['enqName'],
            'class_applied_for' => $validated['enqClass'],
            'source' => $validated['enqSource'],
            'stage' => 'new',
            'notes' => $validated['enqNotes'],
            'assigned_to_id' => auth()->id(),
            'follow_up_at' => $validated['enqFollowUp'] ?: null,
        ]);
        $enquiry->setPhone($validated['enqPhone']);
        $enquiry->save();

        $this->reset(['enqName', 'enqClass', 'enqPhone', 'enqNotes', 'enqFollowUp']);
        $this->dispatch('notify', message: __('Walk-in enquiry recorded.'), type: 'success');
    }

    public function updateEnquiryStage(int $id, string $stage): void
    {
        abort_unless(auth()->user()?->can('admissions.update') === true, 403);

        $enquiry = Enquiry::query()->findOrFail($id);
        $enquiry->update(['stage' => $stage]);
        $this->dispatch('notify', message: __('Enquiry status updated.'), type: 'success');
    }

    public function render(FileStorageService $files): View
    {
        $admissionsQuery = Admission::query()->with(['schoolClass', 'convertedStudent']);
        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $admissionsQuery->where(static function ($q) use ($term): void {
                $q->where('applicant_name', 'like', $term)
                    ->orWhere('application_no', 'like', $term);
            });
        }

        $admissions = $admissionsQuery->latest('id')->get();
        $selectedAdmission = $this->selectedAdmissionId !== null
            ? Admission::query()->with(['statusLogs.changedBy', 'convertedStudent'])->find($this->selectedAdmissionId)
            : null;

        $selectedDocs = [];
        if ($selectedAdmission !== null && is_array($selectedAdmission->documents_json)) {
            foreach ($selectedAdmission->documents_json as $doc) {
                $file = ! empty($doc['file_id']) ? PrivateFile::query()->find($doc['file_id']) : null;
                $selectedDocs[] = [
                    'label' => $doc['label'] ?? 'Document',
                    'name' => $doc['name'] ?? 'file',
                    'url' => $file !== null ? $files->signedUrl($file) : null,
                ];
            }
        }

        return view('livewire.admin.admissions.enquiry-board', [
            'stages' => AdmissionStage::cases(),
            'admissions' => $admissions,
            'enquiries' => Enquiry::query()->with('assignedTo')->latest('id')->get(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->orderBy('name')->get(),
            'years' => AcademicYear::query()->orderByDesc('is_current')->get(),
            'selectedAdmission' => $selectedAdmission,
            'selectedDocs' => $selectedDocs,
        ]);
    }
}
