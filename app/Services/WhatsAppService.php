<?php

namespace App\Services;

use App\Drivers\WhatsApp\CloudWhatsAppDriver;
use App\Drivers\WhatsApp\LogWhatsAppDriver;
use App\Drivers\WhatsApp\WhatsAppDriverInterface;
use App\Enums\WhatsAppMessageStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Guardian;
use App\Models\NoticeDelivery;
use App\Models\School;
use App\Models\WhatsAppAutomationRule;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppOptOut;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppUsageMonthly;
use Illuminate\Support\Facades\RateLimiter;

class WhatsAppService
{
    public function __construct(
        private readonly BlindIndexService $blind,
        private readonly LogWhatsAppDriver $logDriver,
        private readonly CloudWhatsAppDriver $cloudDriver,
    ) {}

    public static function seedDefaultsForSchool(School $school): void
    {
        $defaults = [
            [
                'name' => 'admission_submitted',
                'meta_template_name' => 'admission_confirmation',
                'category' => 'UTILITY',
                'body_en' => 'Dear {{1}}, thank you for applying to {{2}} for {{3}}. Your Application No is {{4}}. Track updates with us.',
                'body_hi' => 'प्रिय {{1}}, {{2}} में {{3}} के लिए आवेदन करने हेतु धन्यवाद। आपका आवेदन क्रमांक {{4}} है।',
                'placeholders_json' => ['parent_name', 'school_name', 'student_name', 'application_no'],
            ],
            [
                'name' => 'admission_status',
                'meta_template_name' => 'admission_status_update',
                'category' => 'UTILITY',
                'body_en' => 'Hello {{1}}, admission status for {{2}} ({{3}}) at {{4}} is now: {{5}}.',
                'body_hi' => 'नमस्ते {{1}}, {{4}} में {{2}} ({{3}}) की प्रवेश स्थिति अब {{5}} है।',
                'placeholders_json' => ['parent_name', 'student_name', 'application_no', 'school_name', 'status'],
            ],
            [
                'name' => 'fee_reminder',
                'meta_template_name' => 'fee_due_reminder',
                'category' => 'UTILITY',
                'body_en' => 'Fee Reminder from {{1}}: Invoice {{2}} for {{3}} (Amount: Rs {{4}}) is due on {{5}}. Pay safely: {{6}}',
                'body_hi' => '{{1}} शुल्क अनुस्मारक: {{3}} का चालान {{2}} (राशि ₹{{4}}) की अंतिम तिथि {{5}} है। भुगतान करें: {{6}}',
                'placeholders_json' => ['school_name', 'invoice_no', 'student_name', 'amount', 'due_date', 'payment_url'],
            ],
            [
                'name' => 'fee_receipt',
                'meta_template_name' => 'fee_payment_receipt',
                'category' => 'UTILITY',
                'body_en' => 'Payment Received at {{1}}! Receipt {{2}} for {{3}} — Amount Rs {{4}} via {{5}}. Thank you.',
                'body_hi' => '{{1}} में शुल्क प्राप्त हुआ! रसीद {{2}} ({{3}}) — राशि ₹{{4}} ({{5}})। धन्यवाद।',
                'placeholders_json' => ['school_name', 'receipt_no', 'student_name', 'amount', 'mode'],
            ],
            [
                'name' => 'absence_alert',
                'meta_template_name' => 'student_absence_alert',
                'category' => 'UTILITY',
                'body_en' => 'Attendance Alert ({{1}}): {{2}} ({{3}}) was marked {{4}} today ({{5}}). Please contact school office if uninformed.',
                'body_hi' => 'उपस्थिति सूचना ({{1}}): {{2}} ({{3}}) आज ({{5}}) {{4}} दर्ज किए गए हैं।',
                'placeholders_json' => ['school_name', 'student_name', 'class_name', 'status', 'date'],
            ],
            [
                'name' => 'result_published',
                'meta_template_name' => 'exam_result_published',
                'category' => 'UTILITY',
                'body_en' => '{{1}}: Results for {{2}} ({{3}}) are now published! Check report card online: {{4}}',
                'body_hi' => '{{1}}: {{2}} ({{3}}) का परीक्षा परिणाम घोषित हो गया है! रिपोर्ट कार्ड देखें: {{4}}',
                'placeholders_json' => ['school_name', 'exam_name', 'class_name', 'result_url'],
            ],
            [
                'name' => 'notice_broadcast',
                'meta_template_name' => 'school_notice_broadcast',
                'category' => 'UTILITY',
                'body_en' => '[{{1}}] {{2}}: {{3}}',
                'body_hi' => '[{{1}}] {{2}}: {{3}}',
                'placeholders_json' => ['school_name', 'title', 'summary'],
            ],
            [
                'name' => 'parent_otp',
                'meta_template_name' => 'portal_login_otp',
                'category' => 'AUTHENTICATION',
                'body_en' => '{{1}} is your Codevexa SchoolOS login OTP for {{2}}. Valid for 10 minutes. Do not share.',
                'body_hi' => '{{2}} पोर्टल लॉगिन के लिए आपका ओटीपी {{1}} है। 10 मिनट तक मान्य।',
                'placeholders_json' => ['otp', 'school_name'],
            ],
        ];

        foreach ($defaults as $tpl) {
            /** @var WhatsAppTemplate $template */
            $template = WhatsAppTemplate::query()
                ->withoutGlobalScopes()
                ->updateOrCreate(
                    ['school_id' => $school->id, 'name' => $tpl['name']],
                    $tpl + ['language' => 'en', 'status' => 'approved']
                );

            if ($tpl['name'] !== 'parent_otp') {
                WhatsAppAutomationRule::query()
                    ->withoutGlobalScopes()
                    ->firstOrCreate(
                        ['school_id' => $school->id, 'event_key' => $tpl['name']],
                        ['is_enabled' => true, 'template_id' => $template->id]
                    );
            }
        }
    }

    public function isRuleEnabled(School $school, string $eventKey): bool
    {
        $rule = WhatsAppAutomationRule::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('event_key', $eventKey)
            ->first();

        return $rule === null ? true : $rule->is_enabled;
    }

    public function isOptedOut(int $schoolId, ?string $phone): bool
    {
        $hash = $this->blind->hashPhone($phone);
        if ($hash === null) {
            return false;
        }

        if (WhatsAppOptOut::query()->withoutGlobalScopes()->where('school_id', $schoolId)->where('phone_hash', $hash)->exists()) {
            return true;
        }

        $hasGuardianOptOut = Guardian::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('phone_hash', $hash)
            ->where('whatsapp_opt_in', false)
            ->exists();

        return $hasGuardianOptOut;
    }

    public function optOut(int $schoolId, string $phone): void
    {
        $hash = $this->blind->hashPhone($phone);
        if ($hash === null) {
            return;
        }

        WhatsAppOptOut::query()
            ->withoutGlobalScopes()
            ->updateOrCreate(
                ['school_id' => $schoolId, 'phone_hash' => $hash],
                ['opted_out_at' => now()]
            );

        Guardian::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('phone_hash', $hash)
            ->update([
                'whatsapp_opt_in' => false,
                'whatsapp_opted_out_at' => now(),
            ]);
    }

    public function optIn(int $schoolId, string $phone): void
    {
        $hash = $this->blind->hashPhone($phone);
        if ($hash === null) {
            return;
        }

        WhatsAppOptOut::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('phone_hash', $hash)
            ->delete();

        Guardian::query()
            ->withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('phone_hash', $hash)
            ->update([
                'whatsapp_opt_in' => true,
                'whatsapp_opt_in_at' => now(),
                'whatsapp_opted_out_at' => null,
            ]);
    }

    public function withinMonthlyQuota(School $school): bool
    {
        $limit = $school->plan !== null ? $school->plan->monthly_whatsapp_limit : 5000;
        $ym = now()->format('Y-m');

        $usage = WhatsAppUsageMonthly::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('year_month', $ym)
            ->first();

        $sentCount = $usage !== null ? $usage->sent_count : 0;

        return $sentCount < $limit;
    }

    /**
     * Queue (or skip if rule disabled / opted out) an automated WhatsApp event message.
     *
     * @param  array<int|string, string>  $variables
     */
    public function queueEvent(
        School $school,
        string $eventKey,
        ?string $toPhone,
        string $recipientName,
        array $variables = [],
        ?string $contextType = null,
        ?int $contextId = null,
        bool $forceSync = false,
        bool $bypassRuleCheck = false,
    ): ?WhatsAppMessage {
        if (! $school->hasModule('whatsapp') || empty($toPhone)) {
            return null;
        }

        if (! $bypassRuleCheck && ! $this->isRuleEnabled($school, $eventKey)) {
            return null;
        }

        $template = WhatsAppTemplate::query()
            ->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('name', $eventKey)
            ->first();

        if ($template === null) {
            self::seedDefaultsForSchool($school);
            $template = WhatsAppTemplate::query()
                ->withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('name', $eventKey)
                ->first();
        }

        $locale = $school->default_locale ?: 'en';
        $rendered = $template !== null
            ? $template->renderBody($variables, $locale)
            : implode(' ', $variables);

        return $this->dispatchMessage(
            school: $school,
            template: $template,
            ruleKey: $eventKey,
            toPhone: $toPhone,
            recipientName: $recipientName,
            variables: $variables,
            renderedBody: $rendered,
            contextType: $contextType,
            contextId: $contextId,
            forceSync: $forceSync,
        );
    }

    /**
     * Queue a custom message text (for Notices or admin quick send).
     */
    public function queueText(
        School $school,
        ?string $toPhone,
        string $recipientName,
        string $body,
        ?string $contextType = null,
        ?int $contextId = null,
        bool $forceSync = false,
    ): ?WhatsAppMessage {
        if (! $school->hasModule('whatsapp') || empty($toPhone)) {
            return null;
        }

        return $this->dispatchMessage(
            school: $school,
            template: null,
            ruleKey: null,
            toPhone: $toPhone,
            recipientName: $recipientName,
            variables: [],
            renderedBody: $body,
            contextType: $contextType,
            contextId: $contextId,
            forceSync: $forceSync,
        );
    }

    public function deliverMessage(WhatsAppMessage $message): void
    {
        $school = School::query()->with('plan')->find($message->school_id);
        if ($school === null) {
            return;
        }

        if ($message->status === WhatsAppMessageStatus::OptedOut) {
            return;
        }

        $normalizedPhone = $message->recipient_phone;
        if (empty($normalizedPhone) || $this->isOptedOut($school->id, $normalizedPhone)) {
            $message->update([
                'status' => WhatsAppMessageStatus::OptedOut,
                'error_message' => 'Recipient opted out or phone missing.',
            ]);

            return;
        }

        if (! $this->withinMonthlyQuota($school)) {
            $message->update([
                'status' => WhatsAppMessageStatus::Failed,
                'error_message' => 'Monthly WhatsApp quota reached for current plan.',
            ]);
            $this->incrementUsage($school->id, failed: true);

            return;
        }

        $rateKey = 'whatsapp-school-'.$school->id;
        $maxPerMin = max(1, (int) config('schoolos.whatsapp.rate_limit_per_minute', 60));
        if (RateLimiter::tooManyAttempts($rateKey, $maxPerMin)) {
            $message->update([
                'status' => WhatsAppMessageStatus::Failed,
                'error_message' => 'Rate limit exceeded. Retry queued.',
            ]);

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $driver = $this->resolveDriver($school);
        $message->loadMissing('template');
        $metaTemplateName = $message->template?->meta_template_name ?: $message->template?->name;

        $result = $driver->send(
            school: $school,
            message: $message,
            toPhone: $normalizedPhone,
            metaTemplateName: $metaTemplateName,
            language: $school->default_locale ?: 'en',
        );

        $message->attempts++;
        $message->driver = $result->driver;

        if ($result->success) {
            $message->status = $result->simulatedDelivered
                ? WhatsAppMessageStatus::Delivered
                : WhatsAppMessageStatus::Sent;
            $message->meta_message_id = $result->messageId;
            $message->sent_at = now();
            if ($result->simulatedDelivered) {
                $message->delivered_at = now();
            }
            $message->error_message = null;
            $message->save();

            NoticeDelivery::query()
                ->withoutGlobalScopes()
                ->where('whatsapp_message_id', $message->id)
                ->update([
                    'status' => $message->status->value,
                    'error_message' => null,
                ]);

            $this->incrementUsage($school->id, failed: false);

            return;
        }

        $message->status = WhatsAppMessageStatus::Failed;
        $message->error_message = $result->errorMessage;
        $message->save();

        NoticeDelivery::query()
            ->withoutGlobalScopes()
            ->where('whatsapp_message_id', $message->id)
            ->update([
                'status' => 'failed',
                'error_message' => $result->errorMessage,
            ]);

        $this->incrementUsage($school->id, failed: true);
    }

    /**
     * @param  array<int|string, string>  $variables
     */
    private function dispatchMessage(
        School $school,
        ?WhatsAppTemplate $template,
        ?string $ruleKey,
        string $toPhone,
        string $recipientName,
        array $variables,
        string $renderedBody,
        ?string $contextType,
        ?int $contextId,
        bool $forceSync,
    ): WhatsAppMessage {
        $normalized = $this->blind->normalizePhone($toPhone);
        $optedOut = $this->isOptedOut($school->id, $normalized);

        /** @var WhatsAppMessage $message */
        $message = new WhatsAppMessage([
            'school_id' => $school->id,
            'template_id' => $template?->id,
            'rule_event_key' => $ruleKey,
            'driver' => $school->whatsapp_driver ?: 'log',
            'direction' => 'outbound',
            'recipient_name' => $recipientName,
            'context_type' => $contextType,
            'context_id' => $contextId,
            'variables_json' => $variables,
            'rendered_body' => $renderedBody,
            'status' => $optedOut ? WhatsAppMessageStatus::OptedOut : WhatsAppMessageStatus::Queued,
            'error_message' => $optedOut ? 'Recipient opted out of WhatsApp notifications.' : null,
        ]);
        $message->setRecipientPhone($normalized);
        $message->save();

        if (! $optedOut) {
            if ($forceSync) {
                $this->deliverMessage($message);
            } else {
                SendWhatsAppMessageJob::dispatch($school->id, $message->id);
            }
        }

        return $message;
    }

    private function resolveDriver(School $school): WhatsAppDriverInterface
    {
        return ($school->whatsapp_driver === 'cloud')
            ? $this->cloudDriver
            : $this->logDriver;
    }

    private function incrementUsage(int $schoolId, bool $failed): void
    {
        $ym = now()->format('Y-m');

        /** @var WhatsAppUsageMonthly $row */
        $row = WhatsAppUsageMonthly::query()
            ->withoutGlobalScopes()
            ->firstOrCreate(
                ['school_id' => $schoolId, 'year_month' => $ym],
                ['sent_count' => 0, 'failed_count' => 0]
            );

        $row->increment($failed ? 'failed_count' : 'sent_count');
    }
}
