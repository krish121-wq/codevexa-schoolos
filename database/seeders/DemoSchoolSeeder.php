<?php

namespace Database\Seeders;

use App\Enums\AdmissionStage;
use App\Enums\AttendanceStatus;
use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\AttendanceEntry;
use App\Models\AttendanceRegister;
use App\Models\CmsBanner;
use App\Models\CmsEvent;
use App\Models\CmsGalleryItem;
use App\Models\CmsPage;
use App\Models\CmsStaffHighlight;
use App\Models\CmsTestimonial;
use App\Models\CmsTopper;
use App\Models\ExamSchedule;
use App\Models\ExamSubject;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeLineItem;
use App\Models\FeeStructure;
use App\Models\GradingScale;
use App\Models\Guardian;
use App\Models\MarkEntry;
use App\Models\Notice;
use App\Models\ResultPublication;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Models\WhatsAppTemplate;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Full Green Valley School demo seeder — 200 students, full data.
 *
 * Run after PhaseOneDemoSeeder (school must already exist).
 * Idempotent: each section skips if data already exists.
 */
class DemoSchoolSeeder extends Seeder
{
    private const FIRST_NAMES_BOYS = [
        'Aarav', 'Vihan', 'Arjun', 'Reyansh', 'Ayaan', 'Krishna', 'Ishaan', 'Shaurya',
        'Atharv', 'Advik', 'Pranav', 'Advait', 'Dhruv', 'Kabir', 'Ritvik', 'Aarush',
        'Kayaan', 'Darsh', 'Veer', 'Arnav', 'Rudra', 'Ayansh', 'Dev', 'Yuvaan', 'Shivansh',
        'Parth', 'Vivaan', 'Kian', 'Rishi', 'Nikhil', 'Rohan', 'Rahul', 'Siddharth',
        'Karthik', 'Varun', 'Aniket', 'Gaurav', 'Tejas', 'Hemant', 'Suraj',
    ];

    private const FIRST_NAMES_GIRLS = [
        'Aadhya', 'Ananya', 'Aaradhya', 'Pari', 'Aanya', 'Riya', 'Myra', 'Sara',
        'Diya', 'Shanaya', 'Priya', 'Avni', 'Ira', 'Nitya', 'Kiara', 'Navya',
        'Ahana', 'Zara', 'Khushi', 'Tanvi', 'Siya', 'Meera', 'Naina', 'Aakriti',
        'Bhavya', 'Divya', 'Isha', 'Kavya', 'Lavanya', 'Mahi', 'Neha', 'Pooja',
        'Roshni', 'Sakshi', 'Trisha', 'Uma', 'Vanya', 'Yukta', 'Zoya', 'Aarti',
    ];

    private const LAST_NAMES = [
        'Sharma', 'Verma', 'Gupta', 'Singh', 'Kumar', 'Patel', 'Shah', 'Mehta',
        'Joshi', 'Agarwal', 'Rastogi', 'Srivastava', 'Mishra', 'Pandey', 'Tripathi',
        'Chaudhary', 'Yadav', 'Tiwari', 'Saxena', 'Shukla', 'Kapoor', 'Malhotra',
        'Khanna', 'Nair', 'Reddy', 'Iyer', 'Pillai', 'Menon', 'Rao', 'Murthy',
    ];

    public function run(): void
    {
        $this->command->info('🏫 Seeding Green Valley demo school with 200 students...');

        $school = School::query()->where('slug', 'green-valley')->first();
        if ($school === null) {
            $this->command->error('❌ Green Valley school not found. Run PhaseOneDemoSeeder first.');

            return;
        }

        app(TenantContext::class)->setSchool($school);
        app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);

        // ─── Academic Years ────────────────────────────────────────────────
        $this->command->info('📅 Creating academic years...');

        /** @var AcademicYear $year2526 */
        $year2526 = AcademicYear::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'label' => '2025-26'],
            ['start_date' => '2025-04-01', 'end_date' => '2026-03-31', 'is_current' => false]
        );

        /** @var AcademicYear $year2627 */
        $year2627 = AcademicYear::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'label' => '2026-27'],
            ['start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true]
        );

        // ─── Classes ───────────────────────────────────────────────────────
        $this->command->info('🏛️ Creating 10 classes...');

        /** @var list<SchoolClass> $classes */
        $classes = [];
        foreach ([
            ['name' => 'Class 1', 'section' => 'A'], ['name' => 'Class 1', 'section' => 'B'],
            ['name' => 'Class 2', 'section' => 'A'], ['name' => 'Class 2', 'section' => 'B'],
            ['name' => 'Class 3', 'section' => 'A'], ['name' => 'Class 3', 'section' => 'B'],
            ['name' => 'Class 4', 'section' => 'A'], ['name' => 'Class 4', 'section' => 'B'],
            ['name' => 'Class 5', 'section' => 'A'], ['name' => 'Class 5', 'section' => 'B'],
        ] as $cfg) {
            $classes[] = SchoolClass::query()->withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'academic_year_id' => $year2627->id, 'name' => $cfg['name'], 'section' => $cfg['section']],
                ['capacity' => 40]
            );
        }

        // ─── Grading Scale ─────────────────────────────────────────────────
        $this->command->info('📊 Creating CBSE grading scale...');
        $gradingScale = GradingScale::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'CBSE Standard'],
            [
                'is_default' => true,
                'ranges_json' => [
                    ['min' => 91, 'max' => 100, 'grade' => 'A1', 'points' => 10.0, 'is_pass' => true],
                    ['min' => 81, 'max' => 90,  'grade' => 'A2', 'points' => 9.0,  'is_pass' => true],
                    ['min' => 71, 'max' => 80,  'grade' => 'B1', 'points' => 8.0,  'is_pass' => true],
                    ['min' => 61, 'max' => 70,  'grade' => 'B2', 'points' => 7.0,  'is_pass' => true],
                    ['min' => 51, 'max' => 60,  'grade' => 'C1', 'points' => 6.0,  'is_pass' => true],
                    ['min' => 41, 'max' => 50,  'grade' => 'C2', 'points' => 5.0,  'is_pass' => true],
                    ['min' => 33, 'max' => 40,  'grade' => 'D',  'points' => 4.0,  'is_pass' => true],
                    ['min' => 0,  'max' => 32,  'grade' => 'E',  'points' => 0.0,  'is_pass' => false],
                ],
            ]
        );

        // ─── Subjects (per class) ─────────────────────────────────────────
        $this->command->info('📚 Creating subjects per class...');
        $subjectDefs = [
            ['name' => 'English',           'code' => 'ENG', 'type' => 'scholastic'],
            ['name' => 'Hindi',             'code' => 'HIN', 'type' => 'scholastic'],
            ['name' => 'Mathematics',       'code' => 'MTH', 'type' => 'scholastic'],
            ['name' => 'Science',           'code' => 'SCI', 'type' => 'scholastic'],
            ['name' => 'Social Studies',    'code' => 'SST', 'type' => 'scholastic'],
            ['name' => 'Computer',          'code' => 'COM', 'type' => 'scholastic'],
            ['name' => 'Art & Craft',       'code' => 'ART', 'type' => 'co-scholastic'],
            ['name' => 'Physical Education', 'code' => 'PE',  'type' => 'co-scholastic'],
        ];

        /** @var array<int, array<string, Subject>> $classSubjects */
        $classSubjects = [];
        foreach ($classes as $class) {
            $classSubjects[$class->id] = [];
            foreach ($subjectDefs as $sd) {
                $classSubjects[$class->id][$sd['name']] = Subject::query()->withoutGlobalScopes()->updateOrCreate(
                    ['school_id' => $school->id, 'school_class_id' => $class->id, 'name' => $sd['name']],
                    ['code' => $sd['code'], 'type' => $sd['type'], 'is_active' => true]
                );
            }
        }

        // ─── Students (200) ───────────────────────────────────────────────
        $this->command->info('👩‍🎓 Creating 200 students...');
        $studentCount = Student::query()->withoutGlobalScopes()->where('school_id', $school->id)->count();
        if ($studentCount < 200) {
            $students = $this->seedStudents($school, $year2627, $classes);
        } else {
            $this->command->warn("   Already {$studentCount} students. Skipping creation.");
            $students = Student::query()->withoutGlobalScopes()
                ->where('school_id', $school->id)->where('academic_year_id', $year2627->id)
                ->get()->all();
        }

        // ─── Fee Structure ─────────────────────────────────────────────────
        $this->command->info('💰 Creating fee heads and structures...');
        $this->seedFeeStructure($school, $year2627, $classes, $students);

        // ─── Admissions ───────────────────────────────────────────────────
        $this->command->info('📝 Creating 10 sample admissions...');
        $this->seedAdmissions($school, $year2627, $classes);

        // ─── Attendance ───────────────────────────────────────────────────
        $this->command->info('📋 Marking 7 days of attendance...');
        $this->seedAttendance($school, $classes);

        // ─── Exams + Marks ─────────────────────────────────────────────────
        $this->command->info('📊 Creating exam schedule and marks...');
        $this->seedExams($school, $year2627, $classes, $students, $classSubjects, $gradingScale);

        // ─── CMS Content ──────────────────────────────────────────────────
        $this->command->info('🌐 Seeding website CMS content...');
        $this->seedCmsContent($school);

        // ─── WhatsApp Templates ───────────────────────────────────────────
        $this->command->info('📱 Seeding WhatsApp templates...');
        $this->seedWhatsAppTemplates($school);

        // ─── Notices ──────────────────────────────────────────────────────
        $this->command->info('📣 Seeding sample notices...');
        $this->seedNotices($school);

        // ─── Timetable ────────────────────────────────────────────────────
        $this->command->info('🗓️ Seeding timetable slots...');
        $this->seedTimetable($school, $classes, $classSubjects);

        // ─── Link Demo Portal Users ───────────────────────────────────────
        $this->linkDemoPortalUsers($school);

        // ─── Summary ──────────────────────────────────────────────────────
        $this->command->info('✅ Green Valley demo school seeded successfully!');
        $this->command->table(
            ['Item', 'Count'],
            [
                ['Students',      Student::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['Classes',       SchoolClass::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['Fee Invoices',  FeeInvoice::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['Admissions',    Admission::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['Exam Schedules', ExamSchedule::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['Notices',       Notice::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
                ['CMS Banners',   CmsBanner::query()->withoutGlobalScopes()->where('school_id', $school->id)->count()],
            ]
        );
    }

    // ─── Students ──────────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     * @return list<Student>
     */
    private function seedStudents(School $school, AcademicYear $year, array $classes): array
    {
        $students = [];
        $totalClasses = count($classes);
        $perClass = (int) ceil(200 / $totalClasses);
        $counter = 1;

        foreach ($classes as $index => $class) {
            $classCount = ($index === $totalClasses - 1)
                ? max(1, 200 - count($students)) : $perClass;

            for ($i = 0; $i < $classCount && count($students) < 200; $i++) {
                $isGirl = $counter % 2 === 0;
                $firstNames = $isGirl ? self::FIRST_NAMES_GIRLS : self::FIRST_NAMES_BOYS;
                $firstName = $firstNames[($counter - 1) % count($firstNames)];
                $lastName = self::LAST_NAMES[($counter - 1) % count(self::LAST_NAMES)];

                $classNum = (int) filter_var($class->name, FILTER_SANITIZE_NUMBER_INT);
                $dob = Carbon::now()->subYears(5 + $classNum)->subMonths(rand(0, 11));

                /** @var Student $student */
                $student = Student::query()->withoutGlobalScopes()->updateOrCreate(
                    ['school_id' => $school->id, 'admission_no' => sprintf('GVS-%04d', $counter)],
                    [
                        'academic_year_id' => $year->id,
                        'school_class_id' => $class->id,
                        'full_name' => "{$firstName} {$lastName}",
                        'roll_no' => $i + 1,
                        'dob' => $dob->toDateString(),
                        'gender' => $isGirl ? 'female' : 'male',
                        'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'A-', 'O-'][rand(0, 5)],
                        'house' => ['Red', 'Blue', 'Green', 'Yellow'][($counter - 1) % 4],
                        'status' => 'active',
                        'dpdp_consent_at' => now()->subDays(rand(1, 180)),
                    ]
                );

                $phone = '+9198'.str_pad((string) (10000000 + $counter), 8, '0', STR_PAD_LEFT);
                $guardian = new Guardian([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'name' => "Sh. {$lastName} (Father)",
                    'relation' => 'father',
                    'is_primary_contact' => true,
                    'whatsapp_opt_in' => true,
                    'whatsapp_opt_in_at' => now()->subDays(rand(1, 180)),
                ]);
                $guardian->setPhone($phone);
                $guardian->saveQuietly();

                $students[] = $student;
                $counter++;
            }
        }

        $this->command->info('   Created '.count($students).' students with guardians.');

        return $students;
    }

    // ─── Fee Structure ─────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     * @param  list<Student>  $students
     */
    private function seedFeeStructure(School $school, AcademicYear $year, array $classes, array $students): void
    {
        // Fee Heads (actual columns: name, code, type, frequency, is_active)
        /** @var FeeHead $tuition */
        $tuition = FeeHead::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Tuition Fee'],
            ['type' => 'tuition', 'frequency' => 'monthly', 'is_active' => true]
        );
        /** @var FeeHead $transport */
        $transport = FeeHead::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Transport Fee'],
            ['type' => 'transport', 'frequency' => 'monthly', 'is_active' => true]
        );
        /** @var FeeHead $library */
        $library = FeeHead::query()->withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'name' => 'Library Fee'],
            ['type' => 'other', 'frequency' => 'annual', 'is_active' => true]
        );

        $classFeeMap = [
            'Class 1' => 2500, 'Class 2' => 2800, 'Class 3' => 3000,
            'Class 4' => 3200, 'Class 5' => 3500,
        ];

        foreach ($classes as $class) {
            $tuitionAmt = $classFeeMap[$class->name] ?? 3000;
            foreach ([
                [$tuition->id, $tuitionAmt, 10], [$transport->id, 800, 10], [$library->id, 500, 10],
            ] as [$headId, $amount, $dueDay]) {
                FeeStructure::query()->withoutGlobalScopes()->updateOrCreate(
                    ['school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id, 'fee_head_id' => $headId],
                    ['amount' => $amount, 'due_day' => $dueDay, 'late_fee_grace_days' => 5, 'late_fee_per_day' => 10]
                );
            }
        }

        // Nov-2026 invoices (idempotent)
        $existing = FeeInvoice::query()->withoutGlobalScopes()
            ->where('school_id', $school->id)->where('billing_period', '2026-11')->count();

        if ($existing > 0) {
            $this->command->warn("   Nov-2026 invoices already exist ({$existing}). Skipping.");

            return;
        }

        $this->command->info('   Generating Nov-2026 invoices...');
        $n = 0;
        foreach ($students as $student) {
            if ($student->school_class_id === null) {
                continue;
            }
            $structures = FeeStructure::query()->withoutGlobalScopes()
                ->where('school_id', $school->id)->where('school_class_id', $student->school_class_id)->get();
            if ($structures->isEmpty()) {
                continue;
            }

            $total = $structures->sum('amount');
            $lateFee = ($n % 7 === 0) ? 50.0 : 0.0;
            $status = ($n % 5 === 0) ? InvoiceStatus::Paid : (($n % 7 === 0) ? InvoiceStatus::Overdue : InvoiceStatus::Due);

            /** @var FeeInvoice $invoice */
            $invoice = FeeInvoice::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'invoice_no' => sprintf('GVS-INV-%05d', $n + 1),
                'billing_period' => '2026-11',
                'issue_date' => Carbon::parse('2026-11-01'),
                'due_date' => Carbon::parse('2026-11-10'),
                'total_amount' => $total,
                'discount_amount' => 0,
                'late_fee_amount' => $lateFee,
                'net_amount' => $total + $lateFee,
                'paid_amount' => $status === InvoiceStatus::Paid ? ($total + $lateFee) : 0,
                'status' => $status,
            ]);

            foreach ($structures as $struct) {
                FeeLineItem::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'invoice_id' => $invoice->id,
                    'fee_head_id' => $struct->fee_head_id,
                    'description' => null,
                    'amount' => $struct->amount,
                    'discount_amount' => 0,
                ]);
            }
            $n++;
        }
        $this->command->info("   Created {$n} invoices.");
    }

    // ─── Admissions ────────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     */
    private function seedAdmissions(School $school, AcademicYear $year, array $classes): void
    {
        if (Admission::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() >= 10) {
            $this->command->warn('   Admissions already seeded. Skipping.');

            return;
        }

        $stages = AdmissionStage::cases();
        $classId = $classes[0]->id;

        for ($i = 1; $i <= 10; $i++) {
            $isGirl = $i % 3 === 0;
            $firstNames = $isGirl ? self::FIRST_NAMES_GIRLS : self::FIRST_NAMES_BOYS;
            $firstName = $firstNames[$i % count($firstNames)];
            $lastName = self::LAST_NAMES[$i % count(self::LAST_NAMES)];
            $phone = '+9199'.str_pad((string) (90000000 + $i), 8, '0', STR_PAD_LEFT);

            $admission = new Admission([
                'school_id' => $school->id,
                'academic_year_id' => $year->id,
                'school_class_id' => $classId,
                'application_no' => sprintf('GVS-%04d', 900 + $i),
                'applicant_name' => "{$firstName} {$lastName}",
                'dob' => Carbon::now()->subYears(5)->subMonths($i)->toDateString(),
                'gender' => $isGirl ? 'female' : 'male',
                'class_applied_for' => 'Class 1',
                'previous_school' => 'ABC Primary School, Lucknow',
                'guardian_name' => "Sh. {$lastName} (Father)",
                'guardian_relation' => 'father',
                'stage' => $stages[$i % count($stages)],
                'review_notes' => "Demo admission #{$i}",
            ]);
            $admission->setGuardianPhone($phone);
            $admission->save();
        }
    }

    // ─── Attendance ────────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     */
    private function seedAttendance(School $school, array $classes): void
    {
        $existing = AttendanceRegister::query()->withoutGlobalScopes()->where('school_id', $school->id)->count();
        if ($existing >= 7 * count($classes)) {
            $this->command->warn('   Attendance already seeded. Skipping.');

            return;
        }

        // Collect last 7 working days
        $days = collect();
        $date = Carbon::now()->subDays(1);
        while ($days->count() < 7) {
            if (! in_array($date->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY])) {
                $days->push($date->toDateString());
            }
            $date->subDay();
        }

        /** @var array<int, list<int>> $classStudentMap */
        $classStudentMap = [];
        foreach ($classes as $class) {
            $classStudentMap[$class->id] = Student::query()->withoutGlobalScopes()
                ->where('school_id', $school->id)->where('school_class_id', $class->id)
                ->pluck('id')->all();
        }

        $registersCreated = 0;
        foreach ($days as $day) {
            foreach ($classes as $class) {
                $register = AttendanceRegister::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'school_class_id' => $class->id, 'date' => $day, 'session' => 'morning'],
                    ['marked_at' => now(), 'locked_at' => now(), 'absence_alerts_sent' => false]
                );
                foreach (($classStudentMap[$class->id] ?? []) as $idx => $studentId) {
                    AttendanceEntry::query()->withoutGlobalScopes()->updateOrCreate(
                        ['school_id' => $school->id, 'register_id' => $register->id, 'student_id' => $studentId],
                        ['status' => ($idx % 10 === 0) ? AttendanceStatus::Absent : AttendanceStatus::Present, 'marked_at' => now()]
                    );
                }
                $registersCreated++;
            }
        }
        $this->command->info("   Created {$registersCreated} attendance registers.");
    }

    // ─── Exams + Marks ─────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     * @param  list<Student>  $students
     * @param  array<int, array<string, Subject>>  $classSubjects
     */
    private function seedExams(School $school, AcademicYear $year, array $classes, array $students, array $classSubjects, GradingScale $gradingScale): void
    {
        if (ExamSchedule::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() > 0) {
            $this->command->warn('   Exams already seeded. Skipping.');

            return;
        }

        $coreSubjectNames = ['English', 'Mathematics', 'Science'];

        /** @var int $publishedById */
        $publishedById = User::query()->withoutGlobalScopes()
            ->where('school_id', $school->id)->where('is_active', true)->value('id') ?? 1;

        foreach ($classes as $class) {
            $exam = ExamSchedule::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'academic_year_id' => $year->id,
                'grading_scale_id' => $gradingScale->id,
                'name' => 'Term 1 Examination',
                'term_name' => 'Term 1',
                'type' => 'term',
                'start_date' => Carbon::now()->subMonths(2)->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->subMonths(2)->endOfMonth()->toDateString(),
            ]);

            ResultPublication::query()->withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id],
                ['published_by_id' => $publishedById, 'published_at' => now()->subWeeks(4)]
            );

            $examSubjectIds = [];
            foreach ($coreSubjectNames as $sName) {
                $subject = $classSubjects[$class->id][$sName] ?? null;
                if ($subject === null) {
                    continue;
                }
                $es = ExamSubject::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'exam_id' => $exam->id,
                    'subject_id' => $subject->id,
                    'school_class_id' => $class->id,
                    'max_marks' => 100,
                    'passing_marks' => 33,
                    'date' => Carbon::now()->subMonths(2)->addDays(rand(1, 10))->toDateString(),
                ]);
                $examSubjectIds[] = $es->id;
            }

            $classStudents = collect($students)->filter(fn (Student $s): bool => $s->school_class_id === $class->id);
            foreach ($classStudents as $student) {
                foreach ($examSubjectIds as $examSubjectId) {
                    MarkEntry::query()->withoutGlobalScopes()->updateOrCreate(
                        ['school_id' => $school->id, 'exam_subject_id' => $examSubjectId, 'student_id' => $student->id],
                        ['marks_obtained' => rand(35, 98), 'is_absent' => false, 'remarks' => null, 'entered_by_id' => null]
                    );
                }
            }
        }
        $this->command->info('   Exam schedules and marks seeded for all classes.');
    }

    // ─── CMS Content ───────────────────────────────────────────────────────

    private function seedCmsContent(School $school): void
    {
        if (! $school->address) {
            $school->update([
                'address' => 'Sector 14, Gomti Nagar Extension',
                'city' => 'Lucknow',
                'state' => 'Uttar Pradesh',
                'pincode' => '226010',
            ]);
        }

        // Banners
        if (CmsBanner::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() === 0) {
            foreach ([
                ['title' => 'A school where every child is known by name', 'subtitle' => 'Small classes, caring teachers, and a campus built around curiosity. Apply online, track your application, and hear from us on WhatsApp the same day.', 'image_path' => 'images/demo/hero-campus.jpg', 'cta_text' => 'Apply online', 'cta_url' => '/apply', 'is_active' => true, 'sort_order' => 1],
                ['title' => 'State Toppers in Class 10 & 12 Boards', 'subtitle' => '100% pass rate with 99.4% distinction average across Science, Commerce & Humanities.', 'image_path' => 'images/demo/hero-campus.jpg', 'cta_text' => 'View Achievements', 'cta_url' => '/achievements', 'is_active' => true, 'sort_order' => 2],
                ['title' => 'New STEM & Robotics Lab Inaugurated', 'subtitle' => 'Hands-on coding, AI, and science discovery for every learner from Class 3 to 12.', 'image_path' => 'images/demo/facility-science-lab.jpg', 'cta_text' => 'Explore Facilities', 'cta_url' => '/facilities', 'is_active' => true, 'sort_order' => 3],
            ] as $b) {
                CmsBanner::query()->withoutGlobalScopes()->create(array_merge($b, ['school_id' => $school->id]));
            }
        } else {
            CmsBanner::query()->withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereNull('image_path')
                ->update(['image_path' => 'images/demo/hero-campus.jpg']);
        }

        // 6 Upcoming Events (relative to today) + 6 News Items
        if (CmsEvent::query()->withoutGlobalScopes()->where('school_id', $school->id)->where('type', '!=', 'news')->count() < 6) {
            foreach ([
                ['title' => 'Annual Science & Robotics Exhibition', 'description' => 'Students from Classes 4–12 showcase working STEM, AI, and renewable energy models.', 'event_date' => now()->addDays(6)->toDateString(), 'venue' => 'Main Academic Block', 'type' => 'academic', 'is_published' => true],
                ['title' => 'Parent-Teacher Interaction (Term 2)', 'description' => 'Individual progress review and academic mentoring sessions with class teachers.', 'event_date' => now()->addDays(12)->toDateString(), 'venue' => 'Respective Classrooms', 'type' => 'meeting', 'is_published' => true],
                ['title' => 'Annual Cultural & Founders Day', 'description' => 'Music, classical dance, theatre, and annual prize distribution ceremony.', 'event_date' => now()->addDays(19)->toDateString(), 'venue' => 'School Auditorium', 'type' => 'cultural', 'is_published' => true],
                ['title' => 'Inter-House Athletics & Sports Meet', 'description' => 'Track and field, relay races, basketball, and cricket finals across all four houses.', 'event_date' => now()->addDays(26)->toDateString(), 'venue' => 'Green Valley Sports Ground', 'type' => 'sports', 'is_published' => true],
                ['title' => 'Career & Olympiad Guidance Workshop', 'description' => 'Expert counselling for Classes 9–12 on JEE, NEET, CUET, and International Olympiads.', 'event_date' => now()->addDays(34)->toDateString(), 'venue' => 'Seminar Hall', 'type' => 'academic', 'is_published' => true],
                ['title' => 'Admissions Open House & Campus Tour', 'description' => 'Prospective parents can tour smart classrooms, labs, and meet our faculty.', 'event_date' => now()->addDays(42)->toDateString(), 'venue' => 'Admissions Reception', 'type' => 'event', 'is_published' => true],
            ] as $e) {
                CmsEvent::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'title' => $e['title']],
                    array_merge($e, ['school_id' => $school->id, 'image_path' => null])
                );
            }
        }

        if (CmsEvent::query()->withoutGlobalScopes()->where('school_id', $school->id)->where('type', 'news')->count() < 6) {
            foreach ([
                ['title' => 'Green Valley Wins Best STEM Innovation Award 2026', 'description' => 'Our Senior Robotics Team secured First Prize at the Uttar Pradesh State STEM Innovation Summit in Lucknow.', 'event_date' => now()->subDays(2)->toDateString(), 'venue' => 'Lucknow Convention Centre', 'type' => 'news', 'is_published' => true],
                ['title' => '100% Distinction in CBSE Class 10 & 12 Mock Boards', 'description' => 'Over 92% of students scored above 85% aggregate in the pre-board evaluations across all streams.', 'event_date' => now()->subDays(6)->toDateString(), 'venue' => 'Academic Wing', 'type' => 'news', 'is_published' => true],
                ['title' => 'New Fleet of 6 Electric GPS-Tracked School Buses Added', 'description' => 'Expanding eco-friendly, safe transport coverage to Gomti Nagar, Indira Nagar, and Hazratganj.', 'event_date' => now()->subDays(11)->toDateString(), 'venue' => 'Transport Bay', 'type' => 'news', 'is_published' => true],
                ['title' => 'Three Students Qualify for National Science Olympiad Finals', 'description' => 'Aarav Sharma, Ananya Verma, and Kabir Tiwari have been selected for the national round in New Delhi.', 'event_date' => now()->subDays(16)->toDateString(), 'venue' => 'Science Department', 'type' => 'news', 'is_published' => true],
                ['title' => 'Digital Library Upgraded with 3,000+ E-Books & Journals', 'description' => 'Students can now access curated CBSE reference e-books and interactive journals from home.', 'event_date' => now()->subDays(21)->toDateString(), 'venue' => 'Central Library', 'type' => 'news', 'is_published' => true],
                ['title' => 'Green Valley Basketball Team Lifts District Trophy', 'description' => 'Our Under-17 Girls and Boys teams clinched gold at the Lucknow Inter-School Basketball Championship.', 'event_date' => now()->subDays(27)->toDateString(), 'venue' => 'Sports Complex', 'type' => 'news', 'is_published' => true],
            ] as $n) {
                CmsEvent::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'title' => $n['title']],
                    array_merge($n, ['school_id' => $school->id, 'image_path' => null])
                );
            }
        }

        // 12 Gallery items across 3 albums
        if (CmsGalleryItem::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() < 12) {
            foreach ([
                ['caption' => 'Main Academic Block', 'album' => 'Campus & Facilities', 'image_path' => 'images/demo/hero-campus.jpg', 'sort_order' => 1],
                ['caption' => 'Central Reading Hall', 'album' => 'Campus & Facilities', 'image_path' => 'images/demo/facility-library.jpg', 'sort_order' => 2],
                ['caption' => 'Composite Science Lab', 'album' => 'Campus & Facilities', 'image_path' => 'images/demo/facility-science-lab.jpg', 'sort_order' => 3],
                ['caption' => 'Smart Interactive Classroom', 'album' => 'Campus & Facilities', 'image_path' => 'images/demo/facility-smart-class.jpg', 'sort_order' => 4],
                ['caption' => 'Computer & AI Studio', 'album' => 'Events & Celebrations', 'image_path' => 'images/demo/facility-computer-lab.jpg', 'sort_order' => 5],
                ['caption' => 'Science & Robotics Expo', 'album' => 'Events & Celebrations', 'image_path' => 'images/demo/facility-science-lab.jpg', 'sort_order' => 6],
                ['caption' => 'GPS Campus Transport', 'album' => 'Events & Celebrations', 'image_path' => 'images/demo/facility-transport.jpg', 'sort_order' => 7],
                ['caption' => 'Library Reading Week', 'album' => 'Events & Celebrations', 'image_path' => 'images/demo/facility-library.jpg', 'sort_order' => 8],
                ['caption' => 'Inter-House Athletics Meet', 'album' => 'Sports & Activities', 'image_path' => 'images/demo/facility-sports.jpg', 'sort_order' => 9],
                ['caption' => 'Morning Campus Assembly', 'album' => 'Sports & Activities', 'image_path' => 'images/demo/hero-campus.jpg', 'sort_order' => 10],
                ['caption' => 'Smart Learning Workshop', 'album' => 'Sports & Activities', 'image_path' => 'images/demo/facility-smart-class.jpg', 'sort_order' => 11],
                ['caption' => 'Coding & Robotics Club', 'album' => 'Sports & Activities', 'image_path' => 'images/demo/facility-computer-lab.jpg', 'sort_order' => 12],
            ] as $g) {
                CmsGalleryItem::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'caption' => $g['caption']],
                    array_merge($g, ['school_id' => $school->id, 'is_active' => true])
                );
            }
        }

        // 8 Staff Profiles
        if (CmsStaffHighlight::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() < 8) {
            foreach ([
                ['name' => 'Dr. Meera Sharma', 'designation' => 'Principal', 'qualification' => 'Ph.D. Education, M.A. English', 'bio' => 'Leading Green Valley since 2010 with a focus on NEP 2020 and holistic student growth.', 'photo_path' => 'images/demo/staff-principal.jpg', 'sort_order' => 1],
                ['name' => 'Mr. Anil Kapoor', 'designation' => 'Vice Principal', 'qualification' => 'M.Ed., M.Sc. Mathematics', 'bio' => '22 years of academic leadership and CBSE curriculum innovation.', 'photo_path' => 'images/demo/staff-2.svg', 'sort_order' => 2],
                ['name' => 'Ms. Priya Nair', 'designation' => 'Head of Science', 'qualification' => 'M.Sc. Physics, B.Ed.', 'bio' => 'Mentoring Olympiad finalists and hands-on STEM laboratory research.', 'photo_path' => 'images/demo/staff-3.svg', 'sort_order' => 3],
                ['name' => 'Mr. Rajesh Verma', 'designation' => 'Head of Computer Science', 'qualification' => 'M.Tech. CSE', 'bio' => 'Guiding coding, Python, AI, and robotics clubs for middle and senior wings.', 'photo_path' => 'images/demo/staff-4.svg', 'sort_order' => 4],
                ['name' => 'Mrs. Neha Gupta', 'designation' => 'Primary Wing Coordinator', 'qualification' => 'M.A. Child Psychology, B.Ed.', 'bio' => 'Creating joyful foundational literacy and numeracy classrooms.', 'photo_path' => 'images/demo/staff-5.svg', 'sort_order' => 5],
                ['name' => 'Mr. Sanjay Kulkarni', 'designation' => 'Senior Mathematics Faculty', 'qualification' => 'M.Sc. Mathematics', 'bio' => '16 years of board exam mentoring with 100% pass track record.', 'photo_path' => 'images/demo/staff-6.svg', 'sort_order' => 6],
                ['name' => 'Ms. Anjali Tiwari', 'designation' => 'Head of Humanities & Languages', 'qualification' => 'M.A. History, B.Ed.', 'bio' => 'Leading debate, Model UN, and literature societies.', 'photo_path' => 'images/demo/staff-7.svg', 'sort_order' => 7],
                ['name' => 'Mr. Deepak Chauhan', 'designation' => 'Director of Physical Education', 'qualification' => 'M.P.Ed., NIS Certified Coach', 'bio' => 'Training district and state-level champions in athletics and basketball.', 'photo_path' => 'images/demo/staff-8.svg', 'sort_order' => 8],
            ] as $s) {
                CmsStaffHighlight::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'name' => $s['name']],
                    array_merge($s, ['school_id' => $school->id, 'is_active' => true])
                );
            }
        }

        // 6 Toppers
        if (CmsTopper::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() < 6) {
            foreach ([
                ['student_name' => 'Aarav Sharma', 'class_name' => 'Class 12 (Science)', 'percentage' => 98.8, 'academic_year' => '2025-26', 'rank_label' => 'District Rank 1', 'photo_path' => 'images/demo/topper-1.svg'],
                ['student_name' => 'Ananya Verma', 'class_name' => 'Class 10', 'percentage' => 98.4, 'academic_year' => '2025-26', 'rank_label' => 'State Merit List', 'photo_path' => 'images/demo/topper-2.svg'],
                ['student_name' => 'Riya Gupta', 'class_name' => 'Class 12 (Commerce)', 'percentage' => 97.6, 'academic_year' => '2025-26', 'rank_label' => 'School Topper', 'photo_path' => 'images/demo/topper-3.svg'],
                ['student_name' => 'Kabir Verma', 'class_name' => 'Class 10', 'percentage' => 97.2, 'academic_year' => '2025-26', 'rank_label' => '100 in Mathematics', 'photo_path' => 'images/demo/topper-4.svg'],
                ['student_name' => 'Diya Tripathi', 'class_name' => 'Class 12 (Humanities)', 'percentage' => 96.8, 'academic_year' => '2025-26', 'rank_label' => 'Subject Topper', 'photo_path' => 'images/demo/topper-5.svg'],
                ['student_name' => 'Siddharth Mishra', 'class_name' => 'Class 10', 'percentage' => 96.4, 'academic_year' => '2025-26', 'rank_label' => 'Olympiad Gold', 'photo_path' => 'images/demo/topper-6.svg'],
            ] as $t) {
                CmsTopper::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'student_name' => $t['student_name']],
                    array_merge($t, ['school_id' => $school->id, 'is_active' => true])
                );
            }
        }

        // 5 Testimonials
        if (CmsTestimonial::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() < 5) {
            foreach ([
                ['author_name' => 'Ramesh Sharma', 'author_role' => 'Parent of Class 5 Student', 'content' => 'Green Valley has transformed my son’s confidence. The teachers are deeply dedicated and WhatsApp updates keep us informed every day.', 'rating' => 5],
                ['author_name' => 'Sunita Verma', 'author_role' => 'Parent of Class 3 Student', 'content' => 'Best CBSE school in Lucknow. My daughter loves the smart classrooms, library, and science activities.', 'rating' => 5],
                ['author_name' => 'Mahesh Patel', 'author_role' => 'Parent of Class 8 Student', 'content' => 'Transparent fee payment, safe GPS buses, and caring faculty. We could not have asked for a better school.', 'rating' => 5],
                ['author_name' => 'Dr. Kavita Saxena', 'author_role' => 'Parent of Class 10 Student', 'content' => 'The board exam preparation and personal attention given by teachers helped my daughter score 97% in pre-boards.', 'rating' => 5],
                ['author_name' => 'Rohan Malhotra', 'author_role' => 'Alumnus (Batch of 2021, IIT Kanpur)', 'content' => 'My years at Green Valley built the scientific foundation and curiosity that carried me to IIT. Forever grateful to the faculty.', 'rating' => 5],
            ] as $t) {
                CmsTestimonial::query()->withoutGlobalScopes()->firstOrCreate(
                    ['school_id' => $school->id, 'author_name' => $t['author_name']],
                    array_merge($t, ['school_id' => $school->id, 'photo_path' => null, 'is_active' => true])
                );
            }
        }

        // 6 CMS Pages
        foreach ([
            ['slug' => 'about', 'title' => 'About Green Valley Public School', 'content_json' => ['body' => "Established in 1998 in Lucknow, Uttar Pradesh, Green Valley Public School is a premier CBSE-affiliated K-12 institution dedicated to nurturing curious, compassionate, and future-ready learners.\n\nOur 6-acre green campus blends smart digital classrooms, modern STEM laboratories, a 12,000-book library, and expansive sports facilities with strong moral values."], 'meta_title' => 'About Us — Green Valley Public School'],
            ['slug' => 'academics', 'title' => 'Academics & Curriculum', 'content_json' => ['body' => "Green Valley Public School follows the CBSE curriculum enriched with NEP 2020 experiential pedagogy from Nursery to Class 12.\n\nWe emphasize conceptual clarity, bilingual fluency, coding & robotics from Class 3, and structured Olympiad & board exam mentorship."], 'meta_title' => 'Academics — Green Valley Public School'],
            ['slug' => 'facilities', 'title' => 'World-Class Campus Facilities', 'content_json' => ['body' => 'Our campus is thoughtfully designed to support academic discovery, physical fitness, creative expression, and student safety at every step.'], 'meta_title' => 'Facilities — Green Valley Public School'],
            ['slug' => 'admissions', 'title' => 'Admissions 2026-27', 'content_json' => ['body' => 'Admissions are open for Nursery through Class 12 for the 2026-27 academic session. Apply online in minutes and receive an instant WhatsApp confirmation.'], 'meta_title' => 'Admissions — Green Valley Public School'],
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'content_json' => ['body' => "Green Valley Public School respects the privacy of students, parents, staff, and website visitors in accordance with India's Digital Personal Data Protection (DPDP) Act.\n\nInformation submitted through our online admission, enquiry, fee payment, and result lookup portals is encrypted, used strictly for educational and administrative purposes, and never sold or shared with third-party marketers.\n\nParents may request data correction or deletion by contacting the school office at office@greenvalley.edu.in."], 'meta_title' => 'Privacy Policy — Green Valley Public School'],
            ['slug' => 'terms', 'title' => 'Terms & Conditions', 'content_json' => ['body' => "By accessing the Green Valley Public School website, parent portal, or online fee payment gateway, you agree to abide by school policies and applicable laws.\n\nOnline fee payments are subject to bank/gateway settlement timelines; digital receipts are issued immediately upon confirmed payment. Admission applications are subject to document verification and seat availability."], 'meta_title' => 'Terms & Conditions — Green Valley Public School'],
        ] as $p) {
            CmsPage::query()->withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'slug' => $p['slug']],
                array_merge($p, ['school_id' => $school->id, 'is_published' => true])
            );
        }

        $this->command->info('   CMS content seeded (3 banners, 6 events, 6 news, 12 gallery, 8 staff, 6 toppers, 5 testimonials, 6 pages).');
    }

    // ─── WhatsApp Templates ────────────────────────────────────────────────

    private function seedWhatsAppTemplates(School $school): void
    {
        if (WhatsAppTemplate::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() > 0) {
            $this->command->warn('   WhatsApp templates already seeded. Skipping.');

            return;
        }

        foreach ([
            ['rule_event_key' => 'admission_confirmation', 'name' => 'admission_confirmation', 'language' => 'en', 'body' => 'Dear {{1}}, your application for {{2}} (Class {{3}}) has been received. Application No: *{{4}}*. We will contact you within 3 working days. - Green Valley School', 'variables' => ['parent_name', 'student_name', 'class_name', 'application_no'], 'is_active' => true],
            ['rule_event_key' => 'fee_reminder', 'name' => 'fee_reminder', 'language' => 'en', 'body' => 'Dear {{1}}, fee of Rs.{{2}} for {{3}} is due on {{4}}. Pay now: {{5}} - Green Valley School', 'variables' => ['parent_name', 'amount', 'student_name', 'due_date', 'payment_link'], 'is_active' => true],
            ['rule_event_key' => 'fee_receipt', 'name' => 'fee_receipt', 'language' => 'en', 'body' => 'Dear {{1}}, payment of Rs.{{2}} for {{3}} received. Receipt: *{{4}}*. Thank you! - Green Valley School', 'variables' => ['parent_name', 'amount', 'student_name', 'receipt_no'], 'is_active' => true],
            ['rule_event_key' => 'absence_alert', 'name' => 'absence_alert', 'language' => 'en', 'body' => 'Dear {{1}}, {{2}} was marked *absent* today ({{3}}) in {{4}}. Please contact school if incorrect. - Green Valley School', 'variables' => ['parent_name', 'student_name', 'date', 'class_name'], 'is_active' => true],
            ['rule_event_key' => 'parent_otp', 'name' => 'parent_otp', 'language' => 'en', 'body' => 'Your Green Valley School portal OTP is *{{1}}*. Valid for 10 minutes. Do not share.', 'variables' => ['otp'], 'is_active' => true],
            ['rule_event_key' => 'result_published', 'name' => 'result_published', 'language' => 'en', 'body' => 'Dear {{1}}, results for {{2}} ({{3}}) are published. View report card: {{4}} - Green Valley School', 'variables' => ['parent_name', 'student_name', 'exam_name', 'portal_link'], 'is_active' => true],
            ['rule_event_key' => 'notice_broadcast', 'name' => 'notice_broadcast', 'language' => 'en', 'body' => "*{{1}}*\n\n{{2}}\n\n- Green Valley School", 'variables' => ['title', 'message'], 'is_active' => true],
        ] as $t) {
            WhatsAppTemplate::query()->withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'rule_event_key' => $t['rule_event_key']],
                array_merge($t, ['school_id' => $school->id])
            );
        }
        $this->command->info('   7 WhatsApp templates seeded.');
    }

    // ─── Notices ───────────────────────────────────────────────────────────

    private function seedNotices(School $school): void
    {
        if (Notice::query()->withoutGlobalScopes()->where('school_id', $school->id)->whereNotNull('published_at')->count() >= 8) {
            $this->command->warn('   Notices already seeded. Skipping.');

            return;
        }

        /** @var int $createdById */
        $createdById = User::query()->withoutGlobalScopes()
            ->where('school_id', $school->id)->where('is_active', true)->value('id') ?? 1;

        foreach ([
            ['title' => 'Winter Vacation Notice', 'body' => 'School will remain closed from December 25 to January 5 for Winter Break. Classes resume January 6 at 8:00 AM.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['whatsapp', 'app'], 'status' => 'sent', 'published_at' => now()->subDays(5)],
            ['title' => 'Annual Day Registration Open', 'body' => 'Parents are cordially invited to confirm their seats for Annual Cultural Day via the Parent Portal.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['whatsapp', 'app'], 'status' => 'sent', 'published_at' => now()->subDays(3)],
            ['title' => 'Heavy Rainfall Advisory — School Closed Tomorrow', 'body' => 'Due to the Lucknow District Magistrate weather advisory, school remains closed tomorrow. Online classes will run as per timetable.', 'audience' => 'all', 'is_emergency' => true, 'channels_json' => ['whatsapp'], 'status' => 'sent', 'published_at' => now()->subDays(1)],
            ['title' => 'Term 2 Fee Payment Reminder', 'body' => 'Term 2 tuition fees are due by the 10th of this month. Pay online via the Pay School Fees portal for instant PDF receipts.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['whatsapp'], 'status' => 'sent', 'published_at' => now()->subDays(10)],
            ['title' => 'Parent-Teacher Meeting (PTM) Schedule Released', 'body' => 'Term 2 Parent-Teacher Interaction is scheduled for next Saturday from 9:00 AM to 1:00 PM. Check your slot in the Parent Portal.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['whatsapp', 'app'], 'status' => 'sent', 'published_at' => now()->subDays(2)],
            ['title' => 'Admissions Open for Session 2026-27', 'body' => 'Online registration is now open for Nursery to Class 11. Sibling priority applications close on December 20.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['whatsapp', 'app'], 'status' => 'sent', 'published_at' => now()->subDays(4)],
            ['title' => 'CBSE Board Practical Exam Timetable (Class 12)', 'body' => 'Internal and external practical assessments for Physics, Chemistry, Biology, and Computer Science begin January 15.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['app'], 'status' => 'sent', 'published_at' => now()->subDays(7)],
            ['title' => 'Annual Sports Meet House Practice Schedule', 'body' => 'Track and field practice sessions will be held from 2:30 PM to 3:45 PM on Monday, Wednesday, and Friday.', 'audience' => 'all', 'is_emergency' => false, 'channels_json' => ['app'], 'status' => 'sent', 'published_at' => now()->subDays(9)],
        ] as $n) {
            Notice::query()->withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'title' => $n['title']],
                array_merge($n, [
                    'school_id' => $school->id,
                    'created_by_id' => $createdById,
                    'attachment_path' => null,
                    'target_ids_json' => null,
                ])
            );
        }
        $this->command->info('   8 published notices seeded.');
    }

    // ─── Timetable ─────────────────────────────────────────────────────────

    /**
     * @param  list<SchoolClass>  $classes
     * @param  array<int, array<string, Subject>>  $classSubjects
     */
    private function seedTimetable(School $school, array $classes, array $classSubjects): void
    {
        if (TimetableSlot::query()->withoutGlobalScopes()->where('school_id', $school->id)->count() > 0) {
            $this->command->warn('   Timetable already seeded. Skipping.');

            return;
        }

        // TimetableSlot columns: school_id, school_class_id, subject_id, teacher_id,
        //                        day_of_week (int 1-7), period_no (int), start_time, end_time, room
        $periods = [
            [1, '08:00', '08:45'], [2, '08:45', '09:30'], [3, '09:30', '10:15'],
            [4, '10:30', '11:15'], [5, '11:15', '12:00'], [6, '13:00', '13:45'], [7, '13:45', '14:30'],
        ];

        $totalSlots = 0;
        foreach ($classes as $class) {
            $subjectList = array_values($classSubjects[$class->id] ?? []);
            if (empty($subjectList)) {
                continue;
            }
            foreach (range(1, 5) as $dayNum) { // 1=Monday … 5=Friday
                foreach ($periods as [$periodNo, $start, $end]) {
                    $subject = $subjectList[($periodNo - 1) % count($subjectList)];
                    TimetableSlot::query()->withoutGlobalScopes()->create([
                        'school_id' => $school->id,
                        'school_class_id' => $class->id,
                        'subject_id' => $subject->id,
                        'teacher_id' => null,
                        'day_of_week' => $dayNum,
                        'period_no' => $periodNo,
                        'start_time' => $start,
                        'end_time' => $end,
                        'room' => 'Room '.($class->id % 10 + 1),
                    ]);
                    $totalSlots++;
                }
            }
        }
        $this->command->info("   {$totalSlots} timetable slots seeded.");
    }

    private function linkDemoPortalUsers(School $school): void
    {
        $parentUser = User::query()->where('email', 'parent@greenvalley.edu.in')->first();
        $studentUser = User::query()->where('email', 'student@greenvalley.edu.in')->first();

        $primaryStudent = Student::query()->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('id')
            ->first();

        if ($primaryStudent !== null && $studentUser !== null && $primaryStudent->user_id === null) {
            $primaryStudent->update(['user_id' => $studentUser->id]);
        }

        if ($parentUser !== null) {
            $demoStudents = Student::query()->withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->orderBy('id')
                ->take(2)
                ->get();

            foreach ($demoStudents as $stu) {
                $guardian = Guardian::query()->withoutGlobalScopes()
                    ->where('student_id', $stu->id)
                    ->first();

                if ($guardian !== null) {
                    $guardian->user_id = $parentUser->id;
                    if (! empty($parentUser->phone_hash)) {
                        $guardian->phone_hash = $parentUser->phone_hash;
                    }
                    $guardian->save();
                }
            }
        }
    }
}
