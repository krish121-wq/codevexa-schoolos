<?php

namespace App\Livewire\Portal;

use App\Enums\InvoiceStatus;
use App\Enums\SystemRole;
use App\Models\AttendanceEntry;
use App\Models\Certificate;
use App\Models\ExamResult;
use App\Models\FeedbackTicket;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\PrivateFile;
use App\Models\ResultPublication;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TimetableSlot;
use App\Services\FileStorageService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.portal')]
#[Title('School Portal')]
class PortalWorkspace extends Component
{
    public string $tab = 'overview';

    public ?int $activeStudentId = null;

    // Leave application
    public string $leaveFrom = '';

    public string $leaveTo = '';

    public string $leaveReason = '';

    // Parent Feedback Ticket
    public string $ticketCategory = 'academics';

    public string $ticketSubject = '';

    public string $ticketMessage = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $this->leaveFrom = now()->addDay()->toDateString();
        $this->leaveTo = now()->addDay()->toDateString();

        $children = $this->resolveAuthorizedChildren();
        if ($children->isNotEmpty()) {
            $sessionChild = session('portal_active_student_id');
            $matched = $sessionChild !== null ? $children->firstWhere('id', (int) $sessionChild) : null;
            $this->activeStudentId = $matched !== null ? $matched->id : $children->first()->id;
            session()->put('portal_active_student_id', $this->activeStudentId);
        }
    }

    public function switchChild(int $studentId): void
    {
        $children = $this->resolveAuthorizedChildren();
        $allowed = $children->firstWhere('id', $studentId);
        abort_if($allowed === null, 403, 'Unauthorized child access.');

        $this->activeStudentId = $allowed->id;
        session()->put('portal_active_student_id', $allowed->id);
        $this->dispatch('notify', message: 'Switched profile to '.$allowed->full_name, type: 'success');
    }

    public function submitLeave(TenantContext $tenant): void
    {
        $school = $tenant->school();
        $student = $this->currentStudent();
        abort_if($school === null || $student === null, 403);

        $validated = $this->validate([
            'leaveFrom' => ['required', 'date'],
            'leaveTo' => ['required', 'date', 'after_or_equal:leaveFrom'],
            'leaveReason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        LeaveRequest::query()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'requested_by_id' => auth()->id(),
            'from_date' => $validated['leaveFrom'],
            'to_date' => $validated['leaveTo'],
            'reason' => $validated['leaveReason'],
            'status' => 'pending',
        ]);

        $this->reset('leaveReason');
        $this->dispatch('notify', message: __('Leave request submitted to class teacher.'), type: 'success');
    }

    public function submitTicket(TenantContext $tenant): void
    {
        $school = $tenant->school();
        abort_if($school === null, 403);

        $validated = $this->validate([
            'ticketCategory' => ['required', 'in:academics,fees,transport,general,complaint'],
            'ticketSubject' => ['required', 'string', 'max:200'],
            'ticketMessage' => ['required', 'string', 'max:2000'],
        ]);

        FeedbackTicket::query()->create([
            'school_id' => $school->id,
            'submitted_by_id' => (int) auth()->id(),
            'student_id' => $this->activeStudentId,
            'category' => $validated['ticketCategory'],
            'subject' => $validated['ticketSubject'],
            'message' => $validated['ticketMessage'],
            'status' => 'open',
        ]);

        $this->reset(['ticketSubject', 'ticketMessage']);
        $this->dispatch('notify', message: __('Feedback / Ticket submitted to school office.'), type: 'success');
    }

    public function render(FileStorageService $files): View
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $children = $this->resolveAuthorizedChildren();
        $student = $this->activeStudentId !== null ? $children->firstWhere('id', $this->activeStudentId) : null;

        $invoices = collect();
        $payments = collect();
        $receiptLinks = [];
        $attendance = collect();
        $results = collect();
        $homework = collect();
        $timetable = collect();
        $leaves = collect();
        $idCard = null;

        if ($student !== null) {
            $invoices = FeeInvoice::query()->where('student_id', $student->id)->latest('id')->get();
            $payments = FeePayment::query()->where('student_id', $student->id)->latest('paid_at')->get();
            foreach ($payments as $p) {
                if (! empty($p->receipt_path)) {
                    $f = PrivateFile::query()->find($p->receipt_path);
                    if ($f !== null) {
                        $receiptLinks[$p->id] = $files->signedUrl($f);
                    }
                }
            }

            $attendance = AttendanceEntry::query()->with('register')->where('student_id', $student->id)->latest('id')->take(30)->get();

            $publishedExamIds = ResultPublication::query()
                ->where('school_class_id', (int) $student->school_class_id)
                ->pluck('exam_id');

            $results = ExamResult::query()
                ->with('exam')
                ->where('student_id', $student->id)
                ->whereIn('exam_id', $publishedExamIds)
                ->latest('id')
                ->get();

            if ($student->school_class_id !== null) {
                $homework = Homework::query()->with(['subject', 'assignedBy'])->where('school_class_id', $student->school_class_id)->latest('due_date')->take(15)->get();
                $timetable = TimetableSlot::query()->with(['subject', 'teacher'])->where('school_class_id', $student->school_class_id)->orderBy('day_of_week')->orderBy('period_no')->get();
            }

            $leaves = LeaveRequest::query()->where('student_id', $student->id)->latest('id')->take(10)->get();
            $idCard = Certificate::query()->where('student_id', $student->id)->where('type', 'id_card')->latest('id')->first();
        }

        $isTeacher = $user->hasRole(SystemRole::Teacher->value);
        $teacherClasses = $isTeacher
            ? SchoolClass::query()->withCount('students')->where('class_teacher_id', $user->id)->get()
            : collect();

        return view('livewire.portal.portal-workspace', [
            'user' => $user,
            'children' => $children,
            'student' => $student,
            'isTeacher' => $isTeacher,
            'teacherClasses' => $teacherClasses,
            'invoices' => $invoices,
            'openDuesTotal' => $invoices->whereIn('status', [InvoiceStatus::Due, InvoiceStatus::Partial, InvoiceStatus::Overdue])->sum(static fn (FeeInvoice $i): float => $i->balanceDue()),
            'payments' => $payments,
            'receiptLinks' => $receiptLinks,
            'attendance' => $attendance,
            'results' => $results,
            'homework' => $homework,
            'timetable' => $timetable,
            'leaves' => $leaves,
            'notices' => Notice::query()->whereNotNull('published_at')->latest('published_at')->take(15)->get(),
            'tickets' => FeedbackTicket::query()->where('submitted_by_id', $user->id)->latest('id')->take(10)->get(),
            'idCard' => $idCard,
        ]);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveAuthorizedChildren(): Collection
    {
        $user = auth()->user();
        if ($user === null) {
            return collect();
        }

        // Student role sees their own Student record
        $ownStudent = Student::query()->with('schoolClass')->where('user_id', $user->id)->first();
        if ($ownStudent !== null && $user->hasRole(SystemRole::Student->value)) {
            return collect([$ownStudent]);
        }

        // Parent role sees children linked by user_id OR verified phone_hash
        $guardianQuery = Guardian::query()->where(static function ($q) use ($user): void {
            $q->where('user_id', $user->id);
            if (! empty($user->phone_hash)) {
                $q->orWhere('phone_hash', $user->phone_hash);
            }
        });

        $studentIds = $guardianQuery->pluck('student_id')->unique();

        return Student::query()->with('schoolClass')->whereIn('id', $studentIds)->orderBy('full_name')->get();
    }

    private function currentStudent(): ?Student
    {
        if ($this->activeStudentId === null) {
            return null;
        }

        return $this->resolveAuthorizedChildren()->firstWhere('id', $this->activeStudentId);
    }
}
