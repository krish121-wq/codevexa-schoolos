<?php

namespace App\Services;

use App\Enums\AdmissionStage;
use App\Models\Admission;
use App\Models\AdmissionStatusLog;
use App\Models\Guardian;
use App\Models\GuardianConsent;
use App\Models\School;
use App\Models\Student;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdmissionService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly WhatsAppService $whatsapp,
    ) {}

    public function generateApplicationNo(School $school): string
    {
        $prefix = strtoupper($school->admission_prefix ?: 'APP');
        $seq = SequenceGenerator::next($school->id, 'admission');

        return SequenceGenerator::format($prefix, $seq, 4);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitPublicApplication(School $school, array $data): Admission
    {
        /** @var Admission $admission */
        $admission = DB::transaction(function () use ($school, $data): Admission {
            $appNo = $this->generateApplicationNo($school);

            /** @var Admission $record */
            $record = new Admission([
                'school_id' => $school->id,
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'school_class_id' => $data['school_class_id'] ?? null,
                'application_no' => $appNo,
                'applicant_name' => $data['applicant_name'],
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'class_applied_for' => $data['class_applied_for'],
                'previous_school' => $data['previous_school'] ?? null,
                'previous_class' => $data['previous_class'] ?? null,
                'guardian_name' => $data['guardian_name'],
                'guardian_relation' => $data['guardian_relation'] ?? 'father',
                'guardian_email_encrypted' => $data['guardian_email'] ?? null,
                'address_encrypted' => $data['address'] ?? null,
                'documents_json' => $data['documents_json'] ?? null,
                'stage' => AdmissionStage::New,
            ]);
            $record->setGuardianPhone($data['guardian_phone'] ?? null);
            $record->save();

            AdmissionStatusLog::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'admission_id' => $record->id,
                'from_stage' => null,
                'to_stage' => AdmissionStage::New->value,
                'remarks' => 'Submitted via online admission form.',
                'created_at' => now(),
            ]);

            return $record;
        });

        $this->audit->log(
            event: 'admission.submitted',
            auditable: $admission,
            newValues: ['application_no' => $admission->application_no, 'class' => $admission->class_applied_for],
            schoolId: $school->id,
        );

        if (! empty($data['guardian_phone'])) {
            $this->whatsapp->queueEvent(
                school: $school,
                eventKey: 'admission_submitted',
                toPhone: (string) $data['guardian_phone'],
                recipientName: (string) $data['guardian_name'],
                variables: [
                    (string) $data['guardian_name'],
                    $school->name,
                    $admission->applicant_name,
                    $admission->application_no,
                ],
                contextType: Admission::class,
                contextId: $admission->id,
            );
        }

        return $admission;
    }

    public function advanceStage(Admission $admission, AdmissionStage|string $newStage, ?string $reason = null): void
    {
        $targetStage = $newStage instanceof AdmissionStage ? $newStage : AdmissionStage::from($newStage);
        $oldStage = $admission->stage;

        $admission->stage = $targetStage;

        if (in_array($targetStage, [AdmissionStage::Approved, AdmissionStage::Rejected], true)) {
            $admission->decision_at = now();
            $admission->decision_by_id = auth()->id();
        }

        if ($targetStage === AdmissionStage::Rejected && $reason !== null) {
            $admission->rejection_reason = $reason;
        } elseif ($reason !== null) {
            $admission->review_notes = $reason;
        }

        $admission->save();

        AdmissionStatusLog::query()->withoutGlobalScopes()->create([
            'school_id' => $admission->school_id,
            'admission_id' => $admission->id,
            'from_stage' => $oldStage->value,
            'to_stage' => $targetStage->value,
            'remarks' => $reason,
            'changed_by_id' => auth()->id(),
            'created_at' => now(),
        ]);

        $this->audit->log(
            event: 'admission.stage_changed',
            auditable: $admission,
            oldValues: ['stage' => $oldStage->value],
            newValues: ['stage' => $targetStage->value, 'remarks' => $reason],
            schoolId: $admission->school_id,
        );

        $school = School::query()->with('plan')->find($admission->school_id);
        if ($school !== null && ! empty($admission->guardian_phone)) {
            $this->whatsapp->queueEvent(
                school: $school,
                eventKey: 'admission_status',
                toPhone: $admission->guardian_phone,
                recipientName: $admission->guardian_name ?: $admission->applicant_name,
                variables: [
                    $admission->guardian_name ?: 'Parent',
                    $admission->applicant_name,
                    $admission->application_no,
                    $school->name,
                    $targetStage->label(),
                ],
                contextType: Admission::class,
                contextId: $admission->id,
            );
        }
    }

    public function convertToStudent(Admission $admission, int $classId, int $academicYearId): Student
    {
        if ($admission->isConverted()) {
            throw new RuntimeException('Admission already converted.');
        }

        if ($admission->stage !== AdmissionStage::Approved) {
            throw new RuntimeException('Admission must be approved before converting.');
        }

        $school = School::query()->findOrFail($admission->school_id);

        /** @var Student $student */
        $student = DB::transaction(function () use ($admission, $school, $classId, $academicYearId): Student {
            $seq = SequenceGenerator::next($school->id, 'student');
            $admissionNo = SequenceGenerator::format($school->admission_prefix ?: 'STD', $seq, 4);

            /** @var Student $createdStudent */
            $createdStudent = Student::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'academic_year_id' => $academicYearId,
                'school_class_id' => $classId,
                'admission_no' => $admissionNo,
                'full_name' => $admission->applicant_name,
                'dob' => $admission->dob,
                'gender' => $admission->gender,
                'previous_school' => $admission->previous_school,
                'address_encrypted' => $admission->address_encrypted,
                'status' => 'active',
                'dpdp_consent_at' => now(),
            ]);

            if (! empty($admission->guardian_name)) {
                $guardian = new Guardian([
                    'school_id' => $school->id,
                    'student_id' => $createdStudent->id,
                    'name' => $admission->guardian_name,
                    'relation' => $admission->guardian_relation ?: 'father',
                    'email_encrypted' => $admission->guardian_email_encrypted,
                    'is_primary_contact' => true,
                    'whatsapp_opt_in' => true,
                    'whatsapp_opt_in_at' => now(),
                ]);
                if (! empty($admission->guardian_phone)) {
                    $guardian->setPhone($admission->guardian_phone);
                }
                $guardian->save();

                GuardianConsent::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'guardian_id' => $guardian->id,
                    'student_id' => $createdStudent->id,
                    'purpose' => 'admission_and_whatsapp',
                    'policy_version' => '1.0',
                    'granted' => true,
                    'granted_at' => now(),
                ]);
            }

            $oldStage = $admission->stage->value;
            $admission->stage = AdmissionStage::Enrolled;
            $admission->converted_student_id = $createdStudent->id;
            $admission->save();

            AdmissionStatusLog::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'admission_id' => $admission->id,
                'from_stage' => $oldStage,
                'to_stage' => AdmissionStage::Enrolled->value,
                'remarks' => 'Converted to student '.$createdStudent->admission_no,
                'changed_by_id' => auth()->id(),
                'created_at' => now(),
            ]);

            return $createdStudent;
        });

        $this->audit->log(
            event: 'admission.converted',
            auditable: $admission,
            newValues: ['student_id' => $student->id, 'admission_no' => $student->admission_no],
            schoolId: $school->id,
        );

        if (! empty($admission->guardian_phone)) {
            $this->whatsapp->queueEvent(
                school: $school,
                eventKey: 'admission_status',
                toPhone: $admission->guardian_phone,
                recipientName: $admission->guardian_name ?: $student->full_name,
                variables: [
                    $admission->guardian_name ?: 'Parent',
                    $student->full_name,
                    $student->admission_no,
                    $school->name,
                    'Enrolled',
                ],
                contextType: Student::class,
                contextId: $student->id,
            );
        }

        return $student;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function attachGuardian(Student $student, array $data): Guardian
    {
        $guardian = new Guardian([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'name' => $data['name'],
            'relation' => $data['relation'] ?? 'father',
            'profession' => $data['profession'] ?? null,
            'is_primary_contact' => (bool) ($data['is_primary_contact'] ?? true),
            'whatsapp_opt_in' => (bool) ($data['whatsapp_opt_in'] ?? true),
            'whatsapp_opt_in_at' => now(),
        ]);

        if (! empty($data['phone'])) {
            $guardian->setPhone((string) $data['phone']);
        }

        $guardian->save();

        return $guardian;
    }
}
