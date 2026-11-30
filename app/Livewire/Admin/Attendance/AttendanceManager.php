<?php

namespace App\Livewire\Admin\Attendance;

use App\Models\AttendanceEntry;
use App\Models\AttendanceRegister;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('components.layouts.admin')]
#[Title('Attendance & Absence Alerts')]
class AttendanceManager extends Component
{
    public string $tab = 'daily';

    public ?int $classId = null;

    public string $date = '';

    public string $session = 'morning';

    /** @var array<int, string> */
    public array $statuses = [];

    /** @var array<int, string> */
    public array $notes = [];

    // Monthly Report
    public string $reportMonth = '';

    // Staff Attendance
    public string $staffDate = '';

    /** @var array<int, string> */
    public array $staffStatuses = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('attendance.view') === true, 403);

        $this->date = now()->toDateString();
        $this->staffDate = now()->toDateString();
        $this->reportMonth = now()->format('Y-m');
        $this->classId = SchoolClass::query()->orderBy('sort_order')->value('id');
        $this->loadRegisterEntries();
        $this->loadStaffEntries();
    }

    public function updatedClassId(): void
    {
        $this->loadRegisterEntries();
    }

    public function updatedDate(): void
    {
        $this->loadRegisterEntries();
    }

    public function updatedSession(): void
    {
        $this->loadRegisterEntries();
    }

    public function loadRegisterEntries(): void
    {
        $this->statuses = [];
        $this->notes = [];
        if ($this->classId === null) {
            return;
        }

        $students = Student::query()
            ->where('school_class_id', $this->classId)
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->orderBy('full_name')
            ->get();

        $register = AttendanceRegister::query()
            ->where('school_class_id', $this->classId)
            ->whereDate('date', $this->date)
            ->where('session', $this->session)
            ->first();

        $existing = $register !== null
            ? AttendanceEntry::query()->where('register_id', $register->id)->get()->keyBy('student_id')
            : collect();

        foreach ($students as $student) {
            /** @var AttendanceEntry|null $entry */
            $entry = $existing->get($student->id);
            $this->statuses[$student->id] = $entry !== null ? $entry->status->value : 'present';
            $this->notes[$student->id] = $entry !== null ? (string) ($entry->note ?? '') : '';
        }
    }

    public function setStudentStatus(int $studentId, string $status): void
    {
        $this->statuses[$studentId] = $status;
    }

    public function saveRegister(TenantContext $tenant, AttendanceService $service): void
    {
        abort_unless(auth()->user()?->can('attendance.mark') === true, 403);
        $school = $tenant->school();
        abort_if($school === null || $this->classId === null, 404);

        $payload = [];
        foreach ($this->statuses as $studentId => $status) {
            $payload[(int) $studentId] = [
                'status' => $status,
                'note' => $this->notes[$studentId] ?? null,
            ];
        }

        try {
            $service->markBulk($school, $this->classId, $this->date, $this->session, $payload, auth()->user());
            $this->dispatch('notify', message: __('Class attendance saved.'), type: 'success');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }

    public function lockCurrentRegister(AttendanceService $service): void
    {
        abort_unless(auth()->user()?->can('attendance.mark') === true, 403);
        if ($this->classId === null) {
            return;
        }

        $register = AttendanceRegister::query()
            ->where('school_class_id', $this->classId)
            ->whereDate('date', $this->date)
            ->where('session', $this->session)
            ->first();

        if ($register === null) {
            $this->dispatch('notify', message: __('Save attendance first before locking.'), type: 'warning');

            return;
        }

        $service->lockRegister($register, (int) auth()->id());
        $this->dispatch('notify', message: __('Attendance register locked.'), type: 'success');
    }

    public function triggerAbsenceAlerts(TenantContext $tenant, AttendanceService $service): void
    {
        abort_unless(auth()->user()?->can('attendance.mark') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        $count = $service->dispatchAbsenceAlertsForSchool($school, $this->date);
        $this->dispatch('notify', message: "Sent {$count} WhatsApp absence alert(s).", type: 'success');
    }

    public function decideLeave(int $leaveId, bool $approve, AttendanceService $service): void
    {
        abort_unless(auth()->user()?->can('attendance.approve_leave') === true, 403);
        $leave = LeaveRequest::query()->findOrFail($leaveId);
        $service->decideLeaveRequest($leave, $approve);
        $this->dispatch('notify', message: $approve ? __('Leave approved.') : __('Leave rejected.'), type: 'success');
    }

    public function loadStaffEntries(): void
    {
        $this->staffStatuses = [];
        $schoolId = app(TenantContext::class)->id();
        if ($schoolId === null) {
            return;
        }

        $staff = User::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->get()
            ->filter(static fn (User $u): bool => ! $u->hasAnyRole(['Parent', 'Student']));

        $existing = StaffAttendance::query()
            ->whereDate('date', $this->staffDate)
            ->get()
            ->keyBy('user_id');

        foreach ($staff as $u) {
            /** @var StaffAttendance|null $row */
            $row = $existing->get($u->id);
            $this->staffStatuses[$u->id] = $row !== null ? $row->status : 'present';
        }
    }

    public function saveStaffAttendance(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('attendance.staff') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 404);

        foreach ($this->staffStatuses as $userId => $status) {
            $existingStaff = StaffAttendance::query()
                ->where('school_id', $schoolId)
                ->where('user_id', (int) $userId)
                ->whereDate('date', $this->staffDate)
                ->first();

            if ($existingStaff !== null) {
                $existingStaff->update(['status' => $status]);
            } else {
                StaffAttendance::query()->create([
                    'school_id' => $schoolId,
                    'user_id' => (int) $userId,
                    'date' => $this->staffDate,
                    'status' => $status,
                ]);
            }
        }

        $this->dispatch('notify', message: __('Staff attendance updated.'), type: 'success');
    }

    public function render(TenantContext $tenant, AttendanceService $service): View
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        $students = $this->classId !== null
            ? Student::query()->where('school_class_id', $this->classId)->where('status', 'active')->orderBy('roll_no')->orderBy('full_name')->get()
            : collect();

        $register = $this->classId !== null
            ? AttendanceRegister::query()->where('school_class_id', $this->classId)->whereDate('date', $this->date)->where('session', $this->session)->first()
            : null;

        $monthlyReport = ($this->tab === 'reports' && $this->classId !== null)
            ? $service->monthlyClassReport($school->id, $this->classId, $this->reportMonth)
            : collect();

        $staffUsers = User::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->get()
            ->filter(static fn (User $u): bool => ! $u->hasAnyRole(['Parent', 'Student']));

        return view('livewire.admin.attendance.attendance-manager', [
            'school' => $school,
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'students' => $students,
            'register' => $register,
            'isLocked' => $register !== null && $register->isLocked($school),
            'monthlyReport' => $monthlyReport,
            'leaveRequests' => LeaveRequest::query()->with(['student.schoolClass', 'requestedBy'])->latest('id')->take(30)->get(),
            'staffUsers' => $staffUsers,
        ]);
    }
}
