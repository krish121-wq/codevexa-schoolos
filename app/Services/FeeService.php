<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\FeeDiscount;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeLedgerEntry;
use App\Models\FeeLineItem;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\FeeReminderLog;
use App\Models\FeeStructure;
use App\Models\PrivateFile;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFeeDiscount;
use App\Models\StudentTransport;
use App\Support\SequenceGenerator;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class FeeService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly FileStorageService $files,
        private readonly WhatsAppService $whatsapp,
    ) {}

    public function generateInvoicesForClass(
        School $school,
        AcademicYear $year,
        SchoolClass $class,
        string $billingPeriod,
        string $dueDate,
    ): int {
        $structures = FeeStructure::query()
            ->withoutGlobalScopes()
            ->with('feeHead')
            ->where('school_id', $school->id)
            ->where('academic_year_id', $year->id)
            ->where('school_class_id', $class->id)
            ->get();

        if ($structures->isEmpty()) {
            return 0;
        }

        $students = Student::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('school_class_id', $class->id)
            ->where('status', 'active')
            ->get();

        $created = 0;

        foreach ($students as $student) {
            $alreadyExists = FeeInvoice::query()
                ->withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('student_id', $student->id)
                ->where('billing_period', $billingPeriod)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $this->createInvoiceForStudent($school, $year, $student, $structures, $billingPeriod, $dueDate);
            $created++;
        }

        return $created;
    }

    /**
     * @param  Collection<int, FeeStructure>  $structures
     */
    public function createInvoiceForStudent(
        School $school,
        AcademicYear $year,
        Student $student,
        Collection $structures,
        string $billingPeriod,
        string $dueDate,
    ): FeeInvoice {
        /** @var FeeInvoice $invoice */
        $invoice = DB::transaction(function () use ($school, $year, $student, $structures, $billingPeriod, $dueDate): FeeInvoice {
            $discounts = StudentFeeDiscount::query()
                ->withoutGlobalScopes()
                ->with('discount')
                ->where('student_id', $student->id)
                ->get()
                ->pluck('discount')
                ->filter(static fn (?FeeDiscount $d): bool => $d !== null && $d->is_active);

            $seq = SequenceGenerator::next($school->id, 'invoice');
            $invoiceNo = SequenceGenerator::format(($school->admission_prefix ?: 'SCH').'-INV', $seq, 4);

            $total = 0.0;
            $discountTotal = 0.0;
            $linePayloads = [];

            foreach ($structures as $structure) {
                $lineAmount = $structure->amount;
                $lineDiscount = 0.0;

                foreach ($discounts as $disc) {
                    /** @var FeeDiscount $disc */
                    $heads = $disc->applicable_heads_json;
                    if ($heads === null || in_array($structure->fee_head_id, $heads, true)) {
                        $lineDiscount += $disc->type === 'percent'
                            ? round($lineAmount * ($disc->value / 100), 2)
                            : min($lineAmount, $disc->value);
                    }
                }

                $lineDiscount = min($lineAmount, round($lineDiscount, 2));
                $total += $lineAmount;
                $discountTotal += $lineDiscount;

                $headName = $structure->feeHead !== null ? $structure->feeHead->name : 'Fee';
                $linePayloads[] = [
                    'school_id' => $school->id,
                    'fee_head_id' => $structure->fee_head_id,
                    'description' => $headName,
                    'amount' => $lineAmount,
                    'discount_amount' => $lineDiscount,
                ];
            }

            // Include transport route fee if student assigned
            $transport = StudentTransport::query()
                ->withoutGlobalScopes()
                ->with('route')
                ->where('student_id', $student->id)
                ->first();

            if ($transport !== null && $transport->route !== null && $transport->route->fee_amount > 0) {
                $transportHead = FeeHead::query()
                    ->withoutGlobalScopes()
                    ->firstOrCreate(
                        ['school_id' => $school->id, 'type' => 'transport'],
                        ['name' => 'Transport Fee', 'code' => 'TRN', 'frequency' => 'monthly', 'is_active' => true]
                    );

                $tAmt = $transport->route->fee_amount;
                $total += $tAmt;
                $linePayloads[] = [
                    'school_id' => $school->id,
                    'fee_head_id' => $transportHead->id,
                    'description' => 'Transport ('.$transport->route->name.')',
                    'amount' => $tAmt,
                    'discount_amount' => 0.0,
                ];
            }

            $net = max(0.0, round($total - $discountTotal, 2));

            /** @var FeeInvoice $inv */
            $inv = FeeInvoice::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'invoice_no' => $invoiceNo,
                'billing_period' => $billingPeriod,
                'total_amount' => round($total, 2),
                'discount_amount' => round($discountTotal, 2),
                'late_fee_amount' => 0.0,
                'net_amount' => $net,
                'paid_amount' => 0.0,
                'issue_date' => now()->toDateString(),
                'due_date' => $dueDate,
                'status' => InvoiceStatus::Due,
                'payment_link_token' => Str::random(40),
            ]);

            foreach ($linePayloads as $payload) {
                FeeLineItem::query()->withoutGlobalScopes()->create($payload + ['invoice_id' => $inv->id]);
            }

            $currentBal = $this->currentStudentBalance($school->id, $student->id);
            FeeLedgerEntry::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'invoice_id' => $inv->id,
                'entry_type' => 'debit',
                'amount' => $net,
                'balance_after' => round($currentBal + $net, 2),
                'narration' => "Invoice {$invoiceNo} ({$billingPeriod})",
                'created_at' => now(),
            ]);

            return $inv;
        });

        return $invoice;
    }

    /**
     * Record a verified payment (Cash/Cheque/UPI or Server-Verified Razorpay Webhook).
     *
     * @param  array<string, mixed>  $meta
     */
    public function recordPayment(
        FeeInvoice $invoice,
        float $amount,
        string $mode,
        array $meta = [],
        ?int $collectedById = null,
    ): FeePayment {
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be positive.');
        }

        if (! empty($meta['razorpay_payment_id'])) {
            $existing = FeePayment::query()
                ->withoutGlobalScopes()
                ->where('razorpay_payment_id', (string) $meta['razorpay_payment_id'])
                ->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $school = School::query()->with('plan')->findOrFail($invoice->school_id);

        /** @var FeePayment $payment */
        $payment = DB::transaction(function () use ($invoice, $school, $amount, $mode, $meta, $collectedById): FeePayment {
            /** @var FeeInvoice $lockedInvoice */
            $lockedInvoice = FeeInvoice::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);

            $seq = SequenceGenerator::next($school->id, 'receipt');
            $receiptNo = SequenceGenerator::format(($school->admission_prefix ?: 'SCH').'-RCP', $seq, 4);

            /** @var FeePayment $created */
            $created = FeePayment::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'invoice_id' => $lockedInvoice->id,
                'student_id' => $lockedInvoice->student_id,
                'amount' => round($amount, 2),
                'payment_mode' => $mode,
                'razorpay_order_id' => $meta['razorpay_order_id'] ?? null,
                'razorpay_payment_id' => $meta['razorpay_payment_id'] ?? null,
                'razorpay_signature' => $meta['razorpay_signature'] ?? null,
                'cheque_no' => $meta['cheque_no'] ?? null,
                'bank_name' => $meta['bank_name'] ?? null,
                'reference_no' => $meta['reference_no'] ?? null,
                'status' => 'captured',
                'receipt_no' => $receiptNo,
                'collected_by_id' => $collectedById,
                'paid_at' => now(),
            ]);

            $newPaid = round($lockedInvoice->paid_amount + $amount, 2);
            $newStatus = $newPaid >= $lockedInvoice->net_amount ? InvoiceStatus::Paid : InvoiceStatus::Partial;

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            $currentBal = $this->currentStudentBalance($school->id, $lockedInvoice->student_id);
            FeeLedgerEntry::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'student_id' => $lockedInvoice->student_id,
                'invoice_id' => $lockedInvoice->id,
                'payment_id' => $created->id,
                'entry_type' => 'credit',
                'amount' => round($amount, 2),
                'balance_after' => max(0.0, round($currentBal - $amount, 2)),
                'narration' => "Receipt {$receiptNo} ({$mode})",
                'created_at' => now(),
            ]);

            return $created;
        });

        $receiptFile = app(TenantContext::class)->runAs($school, fn (): PrivateFile => $this->generateReceiptPdf($school, $payment));
        $payment->update(['receipt_path' => $receiptFile->id]);

        $this->audit->log(
            event: 'fee.payment_recorded',
            auditable: $payment,
            newValues: ['receipt_no' => $payment->receipt_no, 'amount' => $payment->amount, 'mode' => $mode],
            schoolId: $school->id,
        );

        app(TenantContext::class)->runAs($school, function () use ($school, $payment, $mode): void {
            $payment->loadMissing('student.guardians');
            $guardian = $payment->student->primaryGuardian();
            if ($guardian !== null && ! empty($guardian->phone)) {
                $studentName = $payment->student->full_name ?: 'Student';
                $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'fee_receipt',
                    toPhone: $guardian->phone,
                    recipientName: $guardian->name,
                    variables: [
                        $school->name,
                        (string) $payment->receipt_no,
                        $studentName,
                        number_format($payment->amount, 2),
                        strtoupper($mode),
                    ],
                    contextType: FeePayment::class,
                    contextId: $payment->id,
                );
            }
        });

        return $payment;
    }

    public function generateReceiptPdf(School $school, FeePayment $payment): PrivateFile
    {
        $payment->loadMissing(['invoice.lineItems.feeHead', 'student.schoolClass']);

        $html = view('pdf.fee-receipt', [
            'school' => $school,
            'payment' => $payment,
            'invoice' => $payment->invoice,
            'student' => $payment->student,
        ])->render();

        $pdfBytes = Pdf::loadHTML($html)->setPaper('a4')->output();

        return $this->files->storeGeneratedContent(
            contents: $pdfBytes,
            filename: ($payment->receipt_no ?: 'receipt-'.$payment->id).'.pdf',
            mimeType: 'application/pdf',
            directory: 'receipts',
            owner: $payment,
            schoolId: $school->id,
        );
    }

    public function issueRefund(FeePayment $payment, float $amount, string $reason, ?int $actorId = null): FeeRefund
    {
        if ($amount <= 0 || $amount > $payment->amount) {
            throw new RuntimeException('Invalid refund amount.');
        }

        /** @var FeeRefund $refund */
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $actorId): FeeRefund {
            $lockedInvoice = FeeInvoice::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->invoice_id);

            /** @var FeeRefund $created */
            $created = FeeRefund::query()->withoutGlobalScopes()->create([
                'school_id' => $payment->school_id,
                'payment_id' => $payment->id,
                'amount' => round($amount, 2),
                'reason' => $reason,
                'refunded_by_id' => $actorId,
                'refunded_at' => now(),
            ]);

            $payment->update(['status' => 'refunded']);

            $newPaid = max(0.0, round($lockedInvoice->paid_amount - $amount, 2));
            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'status' => $newPaid <= 0 ? InvoiceStatus::Due : InvoiceStatus::Partial,
            ]);

            $currentBal = $this->currentStudentBalance($payment->school_id, $payment->student_id);
            FeeLedgerEntry::query()->withoutGlobalScopes()->create([
                'school_id' => $payment->school_id,
                'student_id' => $payment->student_id,
                'invoice_id' => $lockedInvoice->id,
                'payment_id' => $payment->id,
                'entry_type' => 'debit',
                'amount' => round($amount, 2),
                'balance_after' => round($currentBal + $amount, 2),
                'narration' => 'Refund for '.$payment->receipt_no.': '.$reason,
                'created_at' => now(),
            ]);

            return $created;
        });

        $this->audit->log('fee.refund_issued', $refund, newValues: ['amount' => $amount, 'reason' => $reason], schoolId: $payment->school_id);

        return $refund;
    }

    public function applyOverdueLateFees(School $school): int
    {
        $rule = is_array($school->late_fee_rule_json) ? $school->late_fee_rule_json : [];
        $graceDays = (int) ($rule['grace_days'] ?? 3);
        $perDay = (float) ($rule['per_day'] ?? 20.0);

        if ($perDay <= 0.0) {
            return 0;
        }

        $today = now($school->timezone ?: 'Asia/Kolkata')->startOfDay();
        $openInvoices = FeeInvoice::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->whereDate('due_date', '<', $today->toDateString())
            ->get();

        $updated = 0;
        foreach ($openInvoices as $inv) {
            $daysPastDue = (int) Carbon::parse($inv->due_date)->startOfDay()->diffInDays($today);
            $chargeableDays = max(0, $daysPastDue - $graceDays);
            $newLate = round($chargeableDays * $perDay, 2);

            if ($inv->status !== InvoiceStatus::Overdue || $newLate > $inv->late_fee_amount) {
                $baseNet = round($inv->total_amount - $inv->discount_amount, 2);
                $inv->update([
                    'late_fee_amount' => $newLate,
                    'net_amount' => round($baseNet + $newLate, 2),
                    'status' => InvoiceStatus::Overdue,
                ]);
                $updated++;
            }
        }

        return $updated;
    }

    public function sendRemindersForSchool(School $school): int
    {
        if (! $school->hasModule('fees') || ! $this->whatsapp->isRuleEnabled($school, 'fee_reminder')) {
            return 0;
        }

        $offsets = $school->fee_reminder_days_json ?: [-3, 0, 3, 7];
        $today = now($school->timezone ?: 'Asia/Kolkata')->startOfDay();
        $sent = 0;

        $invoices = FeeInvoice::query()
            ->withoutGlobalScopes()
            ->with('student.guardians')
            ->where('school_id', $school->id)
            ->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->get();

        foreach ($invoices as $invoice) {
            // diffInDays($today, false): positive when today is past due_date
            $offset = (int) Carbon::parse($invoice->due_date)->startOfDay()->diffInDays($today, false);
            if (! in_array($offset, $offsets, true)) {
                continue;
            }

            $alreadyReminded = FeeReminderLog::query()
                ->withoutGlobalScopes()
                ->where('invoice_id', $invoice->id)
                ->where('reminder_offset_days', $offset)
                ->where('channel', 'whatsapp')
                ->exists();

            if ($alreadyReminded) {
                continue;
            }

            $guardian = $invoice->student?->primaryGuardian();
            if ($guardian === null || empty($guardian->phone)) {
                continue;
            }

            $studentName = $invoice->student->full_name ?: 'Student';
            $payUrl = url('/pay/'.$invoice->payment_link_token);
            $msg = $this->whatsapp->queueEvent(
                school: $school,
                eventKey: 'fee_reminder',
                toPhone: $guardian->phone,
                recipientName: $guardian->name,
                variables: [
                    $school->name,
                    $invoice->invoice_no,
                    $studentName,
                    number_format($invoice->balanceDue(), 2),
                    $invoice->due_date->format('d M Y'),
                    $payUrl,
                ],
                contextType: FeeInvoice::class,
                contextId: $invoice->id,
            );

            FeeReminderLog::query()->withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'invoice_id' => $invoice->id,
                'reminder_offset_days' => $offset,
                'channel' => 'whatsapp',
                'sent_at' => now(),
                'message_id' => $msg?->meta_message_id,
            ]);

            $invoice->update(['last_reminded_at' => now()]);
            $sent++;
        }

        return $sent;
    }

    public function currentStudentBalance(int $schoolId, int $studentId): float
    {
        $last = FeeLedgerEntry::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->latest('id')
            ->first();

        return $last !== null ? $last->balance_after : 0.0;
    }
}
