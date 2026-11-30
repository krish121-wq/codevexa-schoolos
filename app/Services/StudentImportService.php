<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Import rows from CSV/XLSX array into school students & primary guardian.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int, errors: list<array{row: int, message: string}>}
     */
    public function importRows(School $school, AcademicYear $year, array $rows): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        $classes = SchoolClass::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('academic_year_id', $year->id)
            ->get()
            ->keyBy(static fn (SchoolClass $c): string => mb_strtolower(trim($c->name).'|'.trim($c->section)));

        foreach ($rows as $idx => $row) {
            $rowNumber = $idx + 2;
            $fullName = trim((string) ($row['full_name'] ?? $row['name'] ?? ''));
            $className = trim((string) ($row['class'] ?? ''));
            $section = trim((string) ($row['section'] ?? 'A')) ?: 'A';

            if ($fullName === '' || $className === '') {
                $errors[] = ['row' => $rowNumber, 'message' => 'Missing required student full_name or class.'];

                continue;
            }

            $lookupKey = mb_strtolower($className.'|'.$section);
            /** @var SchoolClass|null $schoolClass */
            $schoolClass = $classes->get($lookupKey);

            if ($schoolClass === null) {
                $schoolClass = SchoolClass::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'academic_year_id' => $year->id,
                    'name' => $className,
                    'section' => $section,
                ]);
                $classes->put($lookupKey, $schoolClass);
            }

            $admissionNo = trim((string) ($row['admission_no'] ?? ''));
            if ($admissionNo !== '') {
                $exists = Student::query()
                    ->withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('admission_no', $admissionNo)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    $errors[] = ['row' => $rowNumber, 'message' => "Duplicate admission_no [{$admissionNo}] skipped."];

                    continue;
                }
            } else {
                $seq = SequenceGenerator::next($school->id, 'student');
                $admissionNo = SequenceGenerator::format($school->admission_prefix ?: 'STD', $seq, 4);
            }

            DB::transaction(function () use ($school, $year, $schoolClass, $admissionNo, $fullName, $row): void {
                /** @var Student $student */
                $student = Student::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'academic_year_id' => $year->id,
                    'school_class_id' => $schoolClass->id,
                    'admission_no' => $admissionNo,
                    'roll_no' => ! empty($row['roll_no']) ? (int) $row['roll_no'] : null,
                    'full_name' => $fullName,
                    'dob' => ! empty($row['dob']) ? date('Y-m-d', strtotime((string) $row['dob'])) : null,
                    'gender' => ! empty($row['gender']) ? mb_strtolower((string) $row['gender']) : null,
                    'status' => 'active',
                    'dpdp_consent_at' => now(),
                ]);

                $guardianName = trim((string) ($row['guardian_name'] ?? ''));
                $guardianPhone = trim((string) ($row['guardian_phone'] ?? ''));
                if ($guardianName !== '' || $guardianPhone !== '') {
                    $guardian = new Guardian([
                        'school_id' => $school->id,
                        'student_id' => $student->id,
                        'name' => $guardianName !== '' ? $guardianName : 'Parent',
                        'relation' => (string) ($row['guardian_relation'] ?? 'father'),
                        'is_primary_contact' => true,
                        'whatsapp_opt_in' => true,
                        'whatsapp_opt_in_at' => now(),
                    ]);
                    if ($guardianPhone !== '') {
                        $guardian->setPhone($guardianPhone);
                    }
                    $guardian->save();
                }
            });

            $imported++;
        }

        $this->audit->log(
            event: 'students.bulk_imported',
            newValues: ['imported' => $imported, 'skipped' => $skipped, 'errors' => count($errors)],
            schoolId: $school->id,
        );

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Parse uploaded CSV/XLSX into associative rows using header line.
     *
     * @return list<array<string, mixed>>
     */
    public function parseUploadedFile(string $realPath): array
    {
        $sheets = Excel::toArray(new class {}, $realPath);
        $sheet = $sheets[0] ?? [];
        if (count($sheet) < 2) {
            return [];
        }

        $headers = array_map(static fn ($h): string => mb_strtolower(trim((string) $h)), $sheet[0]);
        $rows = [];

        foreach (array_slice($sheet, 1) as $line) {
            if (array_filter($line, static fn ($v): bool => $v !== null && trim((string) $v) !== '') === []) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $key) {
                if ($key !== '') {
                    $assoc[$key] = $line[$i] ?? null;
                }
            }
            $rows[] = $assoc;
        }

        return $rows;
    }
}
