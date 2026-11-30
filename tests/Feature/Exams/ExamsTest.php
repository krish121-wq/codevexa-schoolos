<?php

use App\Models\AcademicYear;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\Guardian;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\WhatsAppMessage;
use App\Services\ResultService;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'growth']);
});

it('validates marks entry, computes class ranks, blocks edits after publish, generates report card PDF, and enforces anti-enumeration public lookup', function (): void {
    Storage::fake('local');

    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Exam Valley', 'slug' => 'exam-valley', 'admission_prefix' => 'EXV'],
        ['name' => 'Principal', 'email' => 'p@exv.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];

    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'label' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true,
    ]);
    $class = SchoolClass::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Class 8', 'section' => 'A',
    ]);
    $math = Subject::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'school_class_id' => $class->id, 'name' => 'Mathematics', 'code' => 'MAT',
    ]);

    $s1 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'EXV-001', 'roll_no' => 1, 'dob' => '2013-07-10', 'full_name' => 'Rohan Topper', 'status' => 'active',
    ]);
    $s2 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'EXV-002', 'roll_no' => 2, 'dob' => '2013-08-20', 'full_name' => 'Karan Kumar', 'status' => 'active',
    ]);

    $g1 = new Guardian([
        'school_id' => $school->id, 'student_id' => $s1->id, 'name' => 'Suresh',
        'relation' => 'father', 'is_primary_contact' => true, 'whatsapp_opt_in' => true,
    ]);
    $g1->setPhone('+919844556677');
    $g1->save();

    $exam = null;
    app(TenantContext::class)->runAs($school, function () use ($school, $year, $class, $math, $s1, $s2, $provisioned, &$exam): void {
        $service = app(ResultService::class);
        $scale = $service->ensureDefaultGradingScale($school);

        /** @var ExamSchedule $exam */
        $exam = ExamSchedule::query()->create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'grading_scale_id' => $scale->id,
            'name' => 'Half Yearly 2026', 'type' => 'half_yearly', 'start_date' => '2026-09-01', 'end_date' => '2026-09-10',
        ]);
        $es = ExamSubject::query()->create([
            'school_id' => $school->id, 'exam_id' => $exam->id, 'subject_id' => $math->id,
            'school_class_id' => $class->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);

        // Out-of-range marks rejected
        expect(fn () => $service->saveMarks($school, $es, [$s1->id => ['marks_obtained' => 120]]))
            ->toThrow(RuntimeException::class);

        $service->saveMarks($school, $es, [
            $s1->id => ['marks_obtained' => 95, 'remarks' => 'Outstanding'],
            $s2->id => ['marks_obtained' => 64, 'remarks' => 'Good'],
        ], $provisioned['admin']->id);

        // Draft results MUST NOT leak on public lookup
        expect($service->isPublished($exam->id, $class->id))->toBeFalse();

        // Publish results
        $publishedCount = $service->publishClassResults($school, $exam, $class, $provisioned['admin']->id);
        expect($publishedCount)->toBe(2);

        $res1 = ExamResult::query()->where('student_id', $s1->id)->firstOrFail();
        $res2 = ExamResult::query()->where('student_id', $s2->id)->firstOrFail();

        expect($res1->class_rank)->toBe(1)
            ->and($res1->overall_grade)->toBe('A1')
            ->and($res1->report_card_file_id)->not->toBeNull()
            ->and($res2->class_rank)->toBe(2)
            ->and(WhatsAppMessage::query()->where('rule_event_key', 'result_published')->count())->toBe(1);

        // Editing after publish blocked
        expect(fn () => $service->saveMarks($school, $es, [$s1->id => ['marks_obtained' => 99]]))
            ->toThrow(RuntimeException::class);
    });

    // Wrong DOB fails with generic enumeration-safe message
    $this->withSession(['schoolos_captcha_results' => Hash::make('9')])
        ->post('http://exam-valley.schoolos.local/results', [
            'exam_id' => $exam->id,
            'identifier' => 'EXV-001',
            'dob' => '2000-01-01',
            'captcha' => '9',
        ])
        ->assertSessionHasErrors('identifier');

    // Correct Roll No + DOB succeeds and unlocks PDF download
    $this->withSession(['schoolos_captcha_results' => Hash::make('9')])
        ->post('http://exam-valley.schoolos.local/results', [
            'exam_id' => $exam->id,
            'identifier' => '1',
            'dob' => '2013-07-10',
            'captcha' => '9',
        ])
        ->assertOk()
        ->assertSee('Rohan Topper')
        ->assertSee('95');
});
