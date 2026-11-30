<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceAlert;
use App\Models\AttendanceEntry;
use App\Models\AttendanceRegister;
use App\Models\LeaveRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly WhatsAppService $whatsapp,
    ) {}

    /**
     * @param  array<int, string|array{status: string, note?: string|null}>  $entriesByStudentId
     */
    public function markBulk(
        School $school,
        int $classId,
        string $date,
        string $session,
        array $entriesByStudentId,
        ?User $actor = null,
    ): AttendanceRegister {
        /** @var AttendanceRegister|null $register */
        $register = AttendanceRegister::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('school_class_id', $classId)
            ->whereDate('date', $date)
            ->where('session', $session)
            ->first();

        if ($register === null) {
            /** @var AttendanceRegister $register */
            $register = AttendanceRegister::query()
                ->withoutGlobalScopes()
                ->create([
                    'school_id' => $school->id,
                    'school_class_id' => $classId,
                    'date' => $date,
                    'session' => $session,
                    'marked_at' => now(),
                ]);
        }

        $canOverride = $actor?->can('attendance.override_lock') ?? false;
        if ($register->isLocked($school) && ! $canOverride) {
            throw new RuntimeException('Attendance register is locked or past the edit window.');
        }

        DB::transaction(function () use ($school, $register, $entriesByStudentId, $actor): void {
            if ($register->marked_at === null) {
                $register->marked_at = now();
                $register->save();
            }

            foreach ($entriesByStudentId as $studentId => $payload) {
                $statusVal = is_array($payload) ? (string) $payload['status'] : (string) $payload;
                $note = is_array($payload) ? ($payload['note'] ?? null) : null;
                $status = AttendanceStatus::from($statusVal);
                $actorId = $actor !== null ? $actor->id : auth()->id();

                AttendanceEntry::query()
                    ->withoutGlobalScopes()
                    ->updateOrCreate(
                        [
                            'register_id' => $register->id,
                            'student_id' => (int) $studentId,
                        ],
                        [
                            'school_id' => $school->id,
                            'status' => $status->value,
                            'marked_by_id' => $actorId,
                            'marked_at' => now(),
                            'note' => $note,
                        ]
                    );
            }
        });

        $this->audit->log(
            event: 'attendance.marked',
            auditable: $register,
            newValues: ['class_id' => $classId, 'date' => $date, 'count' => count($entriesByStudentId)],
            schoolId: $school->id,
        );

        return $register;
    }

    public function lockRegister(AttendanceRegister $register, int $actorId): void
    {
        $register->update([
            'locked_at' => now(),
            'locked_by_id' => $actorId,
        ]);

        $this->audit->log(
            event: 'attendance.register_locked',
            auditable: $register,
            schoolId: $register->school_id,
        );
    }

    /**
     * Dispatch automatic WhatsApp alerts for absent students on a given date (max 1 alert per student/day).
     */
    public function dispatchAbsenceAlertsForSchool(School $school, ?string $date = null): int
    {
        if (! $school->hasModule('attendance') || ! $this->whatsapp->isRuleEnabled($school, 'absence_alert')) {
            return 0;
        }

        $targetDate = $date ?: now($school->timezone ?: 'Asia/Kolkata')->toDateString();

        $registers = AttendanceRegister::query()
            ->withoutGlobalScopes()
            ->with('schoolClass')
            ->where('school_id', $school->id)
            ->whereDate('date', $targetDate)
            ->get();

        $sentCount = 0;

        foreach ($registers as $register) {
            $absentEntries = AttendanceEntry::query()
                ->withoutGlobalScopes()
                ->with('student.guardians')
                ->where('register_id', $register->id)
                ->where('status', AttendanceStatus::Absent->value)
                ->get();

            foreach ($absentEntries as $entry) {
                $student = $entry->student;
                if ($student === null) {
                    continue;
                }

                // Atomic duplicate guard: one alert per student per day
                $alreadySent = AttendanceAlert::query()
                    ->withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('student_id', $student->id)
                    ->whereDate('alert_date', $targetDate)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                $guardian = $student->primaryGuardian();
                if ($guardian === null || empty($guardian->phone)) {
                    continue;
                }

                $msg = $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'absence_alert',
                    toPhone: $guardian->phone,
                    recipientName: $guardian->name,
                    variables: [
                        $school->name,
                        $student->full_name,
                        $register->schoolClass?->displayName() ?? 'Class',
                        'Absent',
                        Carbon::parse($targetDate)->format('d M Y'),
                    ],
                    contextType: AttendanceEntry::class,
                    contextId: $entry->id,
                );

                AttendanceAlert::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'alert_date' => $targetDate,
                    'whatsapp_message_id' => $msg?->id,
                    'sent_at' => now(),
                ]);

                $sentCount++;
            }

            $register->update(['absence_alerts_sent' => true]);
        }

        return $sentCount;
    }

    public function decideLeaveRequest(LeaveRequest $leave, bool $approve, ?string $reviewNote = null): void
    {
        $leave->update([
            'status' => $approve ? 'approved' : 'rejected',
            'review_note' => $reviewNote,
            'decided_by_id' => auth()->id(),
            'decided_at' => now(),
        ]);

        $this->audit->log(
            event: 'attendance.leave_decided',
            auditable: $leave,
            newValues: ['status' => $leave->status, 'review_note' => $reviewNote],
            schoolId: $leave->school_id,
        );
    }

    /**
     * @return Collection<int, array{student: Student, total_days: int, present_days: int, absent_days: int, percentage: float, is_low: bool}>
     */
    public function monthlyClassReport(int $schoolId, int $classId, string $yearMonth): Collection
    {
        $start = Carbon::parse($yearMonth.'-01')->startOfMonth()->toDateString();
        $end = Carbon::parse($yearMonth.'-01')->endOfMonth()->toDateString();

        $students = Student::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->orderBy('full_name')
            ->get();

        $registerIds = AttendanceRegister::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('school_class_id', $classId)
            ->whereBetween('date', [$start, $end])
            ->pluck('id');

        $entries = AttendanceEntry::query()
            ->withoutGlobalScopes()
            ->whereIn('register_id', $registerIds)
            ->get()
            ->groupBy('student_id');

        return $students->map(function (Student $student) use ($entries): array {
            /** @var Collection<int, AttendanceEntry> $rows */
            $rows = $entries->get($student->id, collect());
            $total = $rows->count();
            $present = $rows->filter(static fn (AttendanceEntry $e): bool => in_array($e->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();
            $absent = $rows->filter(static fn (AttendanceEntry $e): bool => $e->status === AttendanceStatus::Absent)->count();
            $pct = $total > 0 ? round(($present / $total) * 100, 1) : 100.0;

            return [
                'student' => $student,
                'total_days' => $total,
                'present_days' => $present,
                'absent_days' => $absent,
                'percentage' => $pct,
                'is_low' => $total > 0 && $pct < 75.0,
            ];
        });
    }
}
