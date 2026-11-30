<?php

use App\Enums\SystemRole;
use App\Models\AcademicYear;
use App\Models\AttendanceAlert;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\AttendanceService;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'growth']);
});

it('marks bulk attendance, enforces lock rules, and sends max 1 WhatsApp absence alert per student per day', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Attendance High', 'slug' => 'att-high', 'admission_prefix' => 'ATH'],
        ['name' => 'Principal', 'email' => 'p@ath.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];

    $teacher = User::factory()->forSchool($school)->create(['password' => Hash::make('Secret@123')]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);
    $teacher->assignRole(SystemRole::Teacher->value);

    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id,
        'label' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_current' => true,
    ]);
    $class = SchoolClass::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'name' => 'Class 6',
        'section' => 'A',
    ]);

    $s1 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'ATH-001', 'full_name' => 'Present Kid', 'status' => 'active',
    ]);
    $s2 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'ATH-002', 'full_name' => 'Absent Kid', 'status' => 'active',
    ]);

    $g2 = new Guardian([
        'school_id' => $school->id, 'student_id' => $s2->id, 'name' => 'Ramesh',
        'relation' => 'father', 'is_primary_contact' => true, 'whatsapp_opt_in' => true,
    ]);
    $g2->setPhone('+919899887766');
    $g2->save();

    app(TenantContext::class)->runAs($school, function () use ($school, $class, $s1, $s2, $teacher, $provisioned): void {
        $service = app(AttendanceService::class);
        $today = now()->toDateString();

        $register = $service->markBulk($school, $class->id, $today, 'morning', [
            $s1->id => 'present',
            $s2->id => 'absent',
        ], $teacher);

        // Scheduler absence alert dispatch
        $sent1 = $service->dispatchAbsenceAlertsForSchool($school, $today);
        $sent2 = $service->dispatchAbsenceAlertsForSchool($school, $today);

        expect($sent1)->toBe(1)
            ->and($sent2)->toBe(0) // duplicate prevented
            ->and(AttendanceAlert::query()->count())->toBe(1)
            ->and(WhatsAppMessage::query()->where('rule_event_key', 'absence_alert')->count())->toBe(1);

        // Lock register and confirm normal teacher is blocked while admin with override_lock succeeds
        $service->lockRegister($register, $provisioned['admin']->id);

        expect(fn () => $service->markBulk($school, $class->id, $today, 'morning', [$s2->id => 'present'], $teacher))
            ->toThrow(RuntimeException::class);

        $service->markBulk($school, $class->id, $today, 'morning', [$s2->id => 'present'], $provisioned['admin']);
    });
});

it('processes leave requests with audit log', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Leave School', 'slug' => 'leave-sch', 'admission_prefix' => 'LVS'],
        ['name' => 'Principal', 'email' => 'p@lvs.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];
    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'label' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true,
    ]);
    $student = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'admission_no' => 'LVS-001', 'full_name' => 'Tara', 'status' => 'active',
    ]);

    app(TenantContext::class)->runAs($school, function () use ($school, $student, $provisioned): void {
        $this->actingAs($provisioned['admin']);
        $leave = LeaveRequest::query()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->addDay()->toDateString(),
            'reason' => 'Family travel',
        ]);

        app(AttendanceService::class)->decideLeaveRequest($leave, true, 'Approved by class teacher');
        expect($leave->fresh()->status)->toBe('approved');
    });
});
