<?php

use App\Enums\WhatsAppMessageStatus;
use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\Notice;
use App\Models\NoticeDelivery;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\WebhookEvent;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppUsageMonthly;
use App\Services\NoticeService;
use App\Services\SchoolProvisioner;
use App\Services\WhatsAppService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'starter', 'monthly_whatsapp_limit' => 5]);
});

it('sends via cloud driver when configured and enforces monthly plan quota', function (): void {
    Http::fake([
        'https://graph.facebook.com/*' => Http::response([
            'messages' => [['id' => 'wamid.cloud.999']],
        ], 200),
    ]);

    $plan = Plan::query()->where('slug', 'starter')->first();
    $provisioned = app(SchoolProvisioner::class)->provision(
        [
            'plan_id' => $plan?->id,
            'name' => 'Cloud School',
            'slug' => 'cloud-school',
            'admission_prefix' => 'CLD',
            'whatsapp_driver' => 'cloud',
        ],
        ['name' => 'Admin', 'email' => 'a@cld.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];
    $school->update([
        'whatsapp_phone_number_id' => '1234567890',
        'whatsapp_access_token' => 'test_token_abc',
    ]);

    $wa = app(WhatsAppService::class);
    $msg = $wa->queueText($school, '+919800112233', 'Parent', 'Hello from Cloud API', forceSync: true);
    expect($msg)->not->toBeNull()
        ->and($msg->status)->toBe(WhatsAppMessageStatus::Sent)
        ->and($msg->meta_message_id)->toBe('wamid.cloud.999');

    // Simulate quota exhausted
    WhatsAppUsageMonthly::query()->withoutGlobalScopes()
        ->where('school_id', $school->id)
        ->update(['sent_count' => 5]);

    $blocked = $wa->queueText($school, '+919800112233', 'Parent', 'Over quota test', forceSync: true);
    expect($blocked->status)->toBe(WhatsAppMessageStatus::Failed)
        ->and($blocked->error_message)->toContain('quota');
});

it('verifies Meta webhook signature, processes delivery receipts idempotently, and honours STOP opt-out', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Webhook School', 'slug' => 'wh-school', 'admission_prefix' => 'WHS'],
        ['name' => 'Admin', 'email' => 'a@wh.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];
    $school->update(['whatsapp_app_secret' => 'meta_secret_xyz']);

    $msg = app(WhatsAppService::class)->queueText($school, '+919877665544', 'Suman', 'Fee due', forceSync: true);
    $msg->update(['meta_message_id' => 'wamid.track.123']);

    $payload = json_encode([
        'entry' => [[
            'changes' => [[
                'value' => [
                    'statuses' => [[
                        'id' => 'wamid.track.123',
                        'status' => 'read',
                    ]],
                    'messages' => [[
                        'id' => 'wamid.inbound.1',
                        'from' => '919877665544',
                        'text' => ['body' => 'STOP'],
                    ]],
                ],
            ]],
        ]],
    ], JSON_THROW_ON_ERROR);

    // Invalid signature must 403
    $this->postJson(route('webhooks.whatsapp.handle', ['school' => $school->id]), json_decode($payload, true), [
        'X-Hub-Signature-256' => 'sha256=invalid',
    ])->assertForbidden();

    // Valid HMAC signature updates status & opts out parent
    $validSig = 'sha256='.hash_hmac('sha256', $payload, 'meta_secret_xyz');
    $this->call('POST', route('webhooks.whatsapp.handle', ['school' => $school->id]), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
    ], $payload)->assertOk()->assertJson(['status' => 'ok']);

    expect($msg->fresh()->status)->toBe(WhatsAppMessageStatus::Read)
        ->and(WebhookEvent::query()->where('provider', 'meta_whatsapp')->count())->toBe(1);

    // Duplicate delivery ignored cleanly
    $this->call('POST', route('webhooks.whatsapp.handle', ['school' => $school->id]), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
    ], $payload)->assertOk()->assertJson(['status' => 'duplicate_ignored']);

    // Subsequent WhatsApp send to opted-out phone is blocked automatically
    $suppressed = app(WhatsAppService::class)->queueText($school, '+919877665544', 'Suman', 'Another msg', forceSync: true);
    expect($suppressed->status)->toBe(WhatsAppMessageStatus::OptedOut);
});

it('dispatches targeted notice broadcasts via WhatsApp and app channels', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Notice School', 'slug' => 'notice-school', 'admission_prefix' => 'NTC'],
        ['name' => 'Admin', 'email' => 'a@ntc.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];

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
        'name' => 'Class 5',
        'section' => 'A',
    ]);
    $student = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'school_class_id' => $class->id,
        'admission_no' => 'NTC-0001',
        'full_name' => 'Riya Sen',
        'status' => 'active',
    ]);
    $guardian = new Guardian([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'name' => 'Anil Sen',
        'relation' => 'father',
        'is_primary_contact' => true,
        'whatsapp_opt_in' => true,
    ]);
    $guardian->setPhone('+919855443322');
    $guardian->save();

    app(TenantContext::class)->runAs($school, function () use ($school, $provisioned, $class): void {
        $notice = Notice::query()->create([
            'school_id' => $school->id,
            'created_by_id' => $provisioned['admin']->id,
            'title' => 'School Closed Tomorrow',
            'body' => 'Due to heavy rain advisory.',
            'audience' => 'class',
            'target_ids_json' => [$class->id],
            'channels_json' => ['whatsapp'],
            'is_emergency' => true,
        ]);

        $count = app(NoticeService::class)->dispatchNotice($notice);
        expect($count)->toBe(1)
            ->and(NoticeDelivery::query()->where('notice_id', $notice->id)->where('status', 'delivered')->count())->toBe(1)
            ->and(WhatsAppMessage::query()->where('context_id', $notice->id)->count())->toBe(1);
    });
});
