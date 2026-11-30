<?php

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\FeeDiscount;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Guardian;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFeeDiscount;
use App\Models\WebhookEvent;
use App\Models\WhatsAppMessage;
use App\Services\FeeService;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'growth']);
});

it('generates fee invoices with discounts, verifies Razorpay webhook server-side idempotently, and issues PDF receipt + WhatsApp', function (): void {
    Storage::fake('local');

    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Fee School', 'slug' => 'fee-sch', 'admission_prefix' => 'FES'],
        ['name' => 'Principal', 'email' => 'p@fes.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];
    $school->update([
        'razorpay_webhook_secret' => 'rzp_wh_secret_987',
        'fee_reminder_days_json' => [-3, 0, 3],
    ]);

    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'label' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true,
    ]);
    $class = SchoolClass::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Class 2', 'section' => 'A',
    ]);
    $student = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'FES-0001', 'full_name' => 'Meera Verma', 'status' => 'active',
    ]);
    $guardian = new Guardian([
        'school_id' => $school->id, 'student_id' => $student->id, 'name' => 'Amit Verma',
        'relation' => 'father', 'is_primary_contact' => true, 'whatsapp_opt_in' => true,
    ]);
    $guardian->setPhone('+919822334455');
    $guardian->save();

    $invoice = null;
    app(TenantContext::class)->runAs($school, function () use ($school, $year, $class, $student, &$invoice): void {
        $head = FeeHead::query()->create(['school_id' => $school->id, 'name' => 'Tuition Fee', 'type' => 'tuition']);
        FeeStructure::query()->create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'school_class_id' => $class->id, 'fee_head_id' => $head->id, 'amount' => 4000,
        ]);

        $discount = FeeDiscount::query()->create([
            'school_id' => $school->id, 'name' => 'Sibling 10%', 'category' => 'sibling', 'type' => 'percent', 'value' => 10,
        ]);
        StudentFeeDiscount::query()->create([
            'school_id' => $school->id, 'student_id' => $student->id, 'discount_id' => $discount->id,
        ]);

        $fees = app(FeeService::class);
        $count = $fees->generateInvoicesForClass($school, $year, $class, 'November 2026', now()->addDays(3)->toDateString());
        expect($count)->toBe(1);

        /** @var FeeInvoice $invoice */
        $invoice = FeeInvoice::query()->firstOrFail();
        expect($invoice->total_amount)->toBe(4000.0)
            ->and($invoice->discount_amount)->toBe(400.0)
            ->and($invoice->net_amount)->toBe(3600.0)
            ->and($fees->sendRemindersForSchool($school))->toBe(1) // -3 days reminder
            ->and($fees->sendRemindersForSchool($school))->toBe(0); // idempotent no duplicate reminder
    });

    // Client pending redirect NEVER marks invoice paid
    $this->get(route('public.pay.pending', ['token' => $invoice->payment_link_token]))->assertOk();
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Due);

    // Forged Razorpay webhook signature is rejected (403)
    $payload = json_encode([
        'event' => 'payment.captured',
        'payload' => [
            'payment' => [
                'entity' => [
                    'id' => 'pay_rzp_live_1001',
                    'order_id' => 'order_rzp_1001',
                    'amount' => 360000,
                    'notes' => ['invoice_token' => $invoice->payment_link_token],
                ],
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => 'forged-sig',
    ], $payload)->assertForbidden();

    // Valid webhook signature verifies payment, updates invoice & ledger, issues PDF receipt & WhatsApp alert
    $validSig = hash_hmac('sha256', $payload, 'rzp_wh_secret_987');
    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_unique_1001',
    ], $payload)->assertOk()->assertJson(['status' => 'ok']);

    // Duplicate webhook ignored idempotently
    $this->call('POST', route('webhooks.razorpay'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_unique_1001',
    ], $payload)->assertOk()->assertJson(['status' => 'duplicate_ignored']);

    app(TenantContext::class)->runAs($school, function () use ($invoice, $student): void {
        expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
            ->and($invoice->fresh()->paid_amount)->toBe(3600.0)
            ->and(FeePayment::query()->count())->toBe(1)
            ->and(WebhookEvent::query()->where('provider', 'razorpay')->count())->toBe(1)
            ->and(FeeLedgerEntry::query()->where('student_id', $student->id)->latest('id')->first()?->balance_after)->toBe(0.0)
            ->and(WhatsAppMessage::query()->where('rule_event_key', 'fee_receipt')->count())->toBe(1);

        $payment = FeePayment::query()->firstOrFail();
        expect($payment->receipt_path)->not->toBeNull();
    });
});
