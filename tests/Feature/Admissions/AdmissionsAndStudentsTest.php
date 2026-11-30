<?php

use App\Enums\AdmissionStage;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\Guardian;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\WhatsAppMessage;
use App\Services\AdmissionService;
use App\Services\DpdpService;
use App\Services\SchoolProvisioner;
use App\Services\StudentImportService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'enterprise']);
});

it('submits public admission with captcha, generates prefix number, queues instant WhatsApp, and converts to student', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Green Valley', 'slug' => 'green-valley', 'admission_prefix' => 'GVS'],
        ['name' => 'Principal', 'email' => 'p@gvs.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];
    $other = app(SchoolProvisioner::class)->provision(
        ['name' => 'Sunrise', 'slug' => 'sunrise', 'admission_prefix' => 'SUN'],
        ['name' => 'Principal 2', 'email' => 'p@sun.test', 'password' => 'Secret@123']
    );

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
        'name' => 'Class 1',
        'section' => 'A',
    ]);

    // Seed captcha directly into session for form test
    $this->withSession(['schoolos_captcha_admission' => Hash::make('12')])
        ->post('http://green-valley.schoolos.local/apply', [
            'applicant_name' => 'Diya Sharma',
            'dob' => '2019-05-14',
            'gender' => 'female',
            'class_applied_for' => 'Class 1',
            'guardian_name' => 'Vikram Sharma',
            'guardian_relation' => 'father',
            'guardian_phone' => '+919811223344',
            'address' => '14 Gomti Nagar, Lucknow',
            'captcha' => '12',
            'consent' => '1',
        ])
        ->assertRedirect('http://green-valley.schoolos.local/apply')
        ->assertSessionHas('application_no', 'GVS-0001');

    app(TenantContext::class)->runAs($school, function () use ($class, $year): void {
        /** @var Admission $adm */
        $adm = Admission::query()->where('application_no', 'GVS-0001')->firstOrFail();
        expect($adm->stage)->toBe(AdmissionStage::New);

        // Instant WhatsApp confirmation was created & delivered in log mode
        $wa = WhatsAppMessage::query()->where('context_id', $adm->id)->first();
        expect($wa)->not->toBeNull()
            ->and($wa->rendered_body)->toContain('GVS-0001');

        // Advance stage and convert
        $service = app(AdmissionService::class);
        $service->advanceStage($adm, AdmissionStage::Approved, 'Cleared interaction');
        expect($adm->fresh()->stage)->toBe(AdmissionStage::Approved);

        $student = $service->convertToStudent($adm->fresh(), $class->id, $year->id);
        expect($student->admission_no)->toBe('GVS-0001')
            ->and($student->full_name)->toBe('Diya Sharma')
            ->and($student->guardians()->count())->toBe(1);
    });

    // School B cannot see School A students
    app(TenantContext::class)->runAs($other['school'], function (): void {
        expect(Student::query()->count())->toBe(0);
    });
});

it('imports students cleanly skipping duplicates and anonymizes PII on DPDP erasure', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Oak School', 'slug' => 'oak', 'admission_prefix' => 'OAK'],
        ['name' => 'Admin', 'email' => 'a@oak.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];

    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id,
        'label' => '2026-27',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_current' => true,
    ]);

    app(TenantContext::class)->runAs($school, function () use ($school, $year): void {
        $importer = app(StudentImportService::class);
        $report = $importer->importRows($school, $year, [
            ['admission_no' => 'OAK-101', 'full_name' => 'Kabir Rao', 'class' => 'Class 3', 'section' => 'A', 'guardian_name' => 'Suresh Rao', 'guardian_phone' => '9811002200'],
            ['admission_no' => 'OAK-101', 'full_name' => 'Duplicate Kabir', 'class' => 'Class 3', 'section' => 'A'],
            ['full_name' => '', 'class' => 'Class 3'],
        ]);

        expect($report['imported'])->toBe(1)
            ->and($report['skipped'])->toBe(1)
            ->and(count($report['errors']))->toBe(2);

        $student = Student::query()->with('guardians')->where('admission_no', 'OAK-101')->firstOrFail();

        $dpdp = app(DpdpService::class);
        $exported = $dpdp->exportStudentPackage($student);
        expect($exported['full_name'])->toBe('Kabir Rao')
            ->and($exported['guardians'][0]['phone'])->toBe('+919811002200');

        $dpdp->eraseStudentPii($student);
        $student->refresh();
        $guardian = Guardian::query()->where('student_id', $student->id)->firstOrFail();

        expect($student->status)->toBe('erased')
            ->and($student->full_name)->toStartWith('ANONYMIZED')
            ->and($guardian->phone)->toBeNull();
    });
});

it('serves public school CMS pages and sitemap xml per tenant', function (): void {
    app(SchoolProvisioner::class)->provision(
        ['name' => 'Green Valley', 'slug' => 'green-valley', 'admission_prefix' => 'GVS'],
        ['name' => 'Principal', 'email' => 'p@gvs.test', 'password' => 'Secret@123']
    );

    $this->get('http://green-valley.schoolos.local/')->assertOk()->assertSee('Green Valley');
    $this->get('http://green-valley.schoolos.local/page/about')->assertOk();
    $this->get('http://green-valley.schoolos.local/gallery')->assertOk();
    $this->get('http://green-valley.schoolos.local/events')->assertOk();
    $this->get('http://green-valley.schoolos.local/notices')->assertOk();
    $this->get('http://green-valley.schoolos.local/contact')->assertOk();
    $this->get('http://green-valley.schoolos.local/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=utf-8');
});
