<?php

namespace App\Livewire\Admin\Academics;

use App\Enums\SystemRole;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Academics, Classes & Timetable')]
class AcademicsManager extends Component
{
    public string $tab = 'classes';

    // Academic Year
    public string $yearLabel = '';

    public string $yearStart = '';

    public string $yearEnd = '';

    // Class
    public string $className = '';

    public string $section = 'A';

    public ?int $classYearId = null;

    public ?int $classTeacherId = null;

    public string $roomNo = '';

    // Subject
    public ?int $subjectClassId = null;

    public string $subjectName = '';

    public string $subjectCode = '';

    public string $subjectType = 'core';

    public ?int $subjectTeacherId = null;

    // Timetable
    public ?int $ttClassId = null;

    public ?int $ttSubjectId = null;

    public ?int $ttTeacherId = null;

    public int $ttDay = 1;

    public int $ttPeriod = 1;

    public string $ttStart = '08:30';

    public string $ttEnd = '09:15';

    // Homework
    public ?int $hwClassId = null;

    public ?int $hwSubjectId = null;

    public string $hwTitle = '';

    public string $hwDesc = '';

    public string $hwDue = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('academics.view') === true, 403);

        $year = AcademicYear::query()->where('is_current', true)->first();
        $this->classYearId = $year?->id;
        $firstClassId = SchoolClass::query()->orderBy('sort_order')->value('id');
        $this->subjectClassId = $firstClassId;
        $this->ttClassId = $firstClassId;
        $this->hwClassId = $firstClassId;
        $this->hwDue = now()->addDays(2)->toDateString();
    }

    public function createYear(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('academics.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'yearLabel' => ['required', 'string', 'max:32'],
            'yearStart' => ['required', 'date'],
            'yearEnd' => ['required', 'date', 'after:yearStart'],
        ]);

        AcademicYear::query()->create([
            'school_id' => $schoolId,
            'label' => $validated['yearLabel'],
            'start_date' => $validated['yearStart'],
            'end_date' => $validated['yearEnd'],
            'is_current' => ! AcademicYear::query()->where('is_current', true)->exists(),
        ]);

        $this->reset(['yearLabel', 'yearStart', 'yearEnd']);
        $this->dispatch('notify', message: __('Academic year added.'), type: 'success');
    }

    public function setCurrentYear(int $id): void
    {
        abort_unless(auth()->user()?->can('academics.manage') === true, 403);
        AcademicYear::query()->update(['is_current' => false]);
        AcademicYear::query()->where('id', $id)->update(['is_current' => true]);
        $this->dispatch('notify', message: __('Current academic session switched.'), type: 'success');
    }

    public function createClass(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('academics.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'classYearId' => ['required', 'integer', 'exists:academic_years,id'],
            'className' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:16'],
            'classTeacherId' => ['nullable', 'integer', 'exists:users,id'],
            'roomNo' => ['nullable', 'string', 'max:20'],
        ]);

        SchoolClass::query()->create([
            'school_id' => $schoolId,
            'academic_year_id' => $validated['classYearId'],
            'name' => $validated['className'],
            'section' => strtoupper($validated['section']),
            'class_teacher_id' => $validated['classTeacherId'],
            'room_no' => $validated['roomNo'] ?: null,
            'sort_order' => SchoolClass::query()->count() + 1,
        ]);

        $this->reset(['className', 'roomNo']);
        $this->dispatch('notify', message: __('Class created.'), type: 'success');
    }

    public function createSubject(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('academics.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'subjectClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'subjectName' => ['required', 'string', 'max:100'],
            'subjectCode' => ['nullable', 'string', 'max:20'],
            'subjectType' => ['required', 'in:core,elective,language,co_scholastic'],
            'subjectTeacherId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        Subject::query()->create([
            'school_id' => $schoolId,
            'school_class_id' => $validated['subjectClassId'],
            'teacher_id' => $validated['subjectTeacherId'],
            'name' => $validated['subjectName'],
            'code' => $validated['subjectCode'] ?: null,
            'type' => $validated['subjectType'],
        ]);

        $this->reset(['subjectName', 'subjectCode']);
        $this->dispatch('notify', message: __('Subject assigned.'), type: 'success');
    }

    public function createTimetableSlot(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('academics.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'ttClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'ttSubjectId' => ['required', 'integer', 'exists:subjects,id'],
            'ttTeacherId' => ['nullable', 'integer', 'exists:users,id'],
            'ttDay' => ['required', 'integer', 'between:1,6'],
            'ttPeriod' => ['required', 'integer', 'between:1,10'],
            'ttStart' => ['required'],
            'ttEnd' => ['required'],
        ]);

        TimetableSlot::query()->create([
            'school_id' => $schoolId,
            'school_class_id' => $validated['ttClassId'],
            'subject_id' => $validated['ttSubjectId'],
            'teacher_id' => $validated['ttTeacherId'],
            'day_of_week' => $validated['ttDay'],
            'period_no' => $validated['ttPeriod'],
            'start_time' => $validated['ttStart'],
            'end_time' => $validated['ttEnd'],
        ]);

        $this->dispatch('notify', message: __('Timetable period added.'), type: 'success');
    }

    public function postHomework(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('homework.manage') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'hwClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'hwSubjectId' => ['required', 'integer', 'exists:subjects,id'],
            'hwTitle' => ['required', 'string', 'max:200'],
            'hwDesc' => ['nullable', 'string', 'max:2000'],
            'hwDue' => ['required', 'date'],
        ]);

        Homework::query()->create([
            'school_id' => $schoolId,
            'school_class_id' => $validated['hwClassId'],
            'subject_id' => $validated['hwSubjectId'],
            'assigned_by_id' => (int) auth()->id(),
            'title' => $validated['hwTitle'],
            'description' => $validated['hwDesc'] ?: null,
            'due_date' => $validated['hwDue'],
        ]);

        $this->reset(['hwTitle', 'hwDesc']);
        $this->dispatch('notify', message: __('Homework posted to class & parent portal.'), type: 'success');
    }

    public function render(TenantContext $tenant): View
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        $teachers = User::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->get()
            ->filter(static fn (User $u): bool => $u->hasAnyRole([SystemRole::Teacher->value, SystemRole::SchoolAdmin->value]));

        return view('livewire.admin.academics.academics-manager', [
            'years' => AcademicYear::query()->orderByDesc('is_current')->get(),
            'classes' => SchoolClass::query()->with(['academicYear', 'classTeacher'])->withCount('students')->orderBy('sort_order')->get(),
            'subjects' => Subject::query()->with(['schoolClass', 'teacher'])->orderBy('school_class_id')->get(),
            'timetableSlots' => TimetableSlot::query()->with(['schoolClass', 'subject', 'teacher'])
                ->when($this->ttClassId, fn ($q) => $q->where('school_class_id', $this->ttClassId))
                ->orderBy('day_of_week')
                ->orderBy('period_no')
                ->get(),
            'homeworks' => Homework::query()->with(['schoolClass', 'subject', 'assignedBy'])->latest('id')->take(25)->get(),
            'teachers' => $teachers,
        ]);
    }
}
