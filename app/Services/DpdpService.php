<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Student;

class DpdpService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Export complete student + guardian + academic + fee + attendance package (India DPDP Act right to access).
     *
     * @return array<string, mixed>
     */
    public function exportStudentPackage(Student $student): array
    {
        $student->loadMissing(['schoolClass', 'academicYear', 'guardians', 'consents', 'feeInvoices', 'examResults']);

        $this->audit->log(
            event: 'dpdp.student_exported',
            auditable: $student,
            schoolId: $student->school_id,
        );

        return [
            'exported_at' => now()->toIso8601String(),
            'admission_no' => $student->admission_no,
            'full_name' => $student->full_name,
            'dob' => $student->dob?->toDateString(),
            'gender' => $student->gender,
            'class' => $student->schoolClass?->displayName(),
            'academic_year' => $student->academicYear?->label,
            'status' => $student->status,
            'dpdp_consent_at' => $student->dpdp_consent_at?->toIso8601String(),
            'guardians' => $student->guardians->map(static fn (Guardian $g): array => [
                'name' => $g->name,
                'relation' => $g->relation,
                'phone' => $g->phone,
                'whatsapp_opt_in' => $g->whatsapp_opt_in,
            ])->all(),
            'consents' => $student->consents->map(static fn ($c): array => [
                'purpose' => $c->purpose,
                'granted' => $c->granted,
                'granted_at' => $c->granted_at?->toIso8601String(),
            ])->all(),
            'fee_invoices' => $student->feeInvoices->map(static fn ($inv): array => [
                'invoice_no' => $inv->invoice_no,
                'net_amount' => $inv->net_amount,
                'paid_amount' => $inv->paid_amount,
                'status' => $inv->status->value,
            ])->all(),
        ];
    }

    /**
     * Anonymize personal data of student & unlinked guardians while retaining ledger integrity.
     */
    public function eraseStudentPii(Student $student, string $reason = 'Guardian erasure request'): void
    {
        $student->loadMissing('guardians');

        $student->anonymizePii();

        foreach ($student->guardians as $guardian) {
            $otherActiveChildren = Guardian::query()
                ->withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('phone_hash', $guardian->phone_hash)
                ->where('student_id', '!=', $student->id)
                ->exists();

            if (! $otherActiveChildren) {
                $guardian->anonymizePii();
            }
        }

        $this->audit->log(
            event: 'dpdp.student_erased',
            auditable: $student,
            metadata: ['reason' => $reason],
            schoolId: $student->school_id,
        );
    }
}
