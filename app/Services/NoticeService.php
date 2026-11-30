<?php

namespace App\Services;

use App\Enums\WhatsAppMessageStatus;
use App\Models\Guardian;
use App\Models\Notice;
use App\Models\NoticeDelivery;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NoticeService
{
    public function __construct(
        private readonly WhatsAppService $whatsapp,
        private readonly NotificationFallbackService $fallback,
        private readonly AuditService $audit,
    ) {}

    public function dispatchNotice(Notice $notice): int
    {
        $school = School::query()->with('plan')->findOrFail($notice->school_id);
        $channels = $notice->channels_json ?: ['whatsapp', 'app'];
        $targets = $this->resolveRecipients($notice);

        $dispatched = 0;

        foreach ($targets['guardians'] as $guardian) {
            /** @var Guardian $guardian */
            $whatsappMsg = null;

            if (in_array('whatsapp', $channels, true) && ! empty($guardian->phone)) {
                $prefix = $notice->is_emergency ? 'URGENT: ' : '';
                $whatsappMsg = $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'notice_broadcast',
                    toPhone: $guardian->phone,
                    recipientName: $guardian->name,
                    variables: [
                        $school->name,
                        $prefix.$notice->title,
                        Str::limit($notice->body, 160),
                    ],
                    contextType: Notice::class,
                    contextId: $notice->id,
                );

                $whatsappMsg?->refresh();
                $status = match ($whatsappMsg?->status) {
                    WhatsAppMessageStatus::Delivered => 'delivered',
                    WhatsAppMessageStatus::Sent => 'sent',
                    WhatsAppMessageStatus::Failed, WhatsAppMessageStatus::OptedOut => 'failed',
                    default => 'queued',
                };

                NoticeDelivery::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'notice_id' => $notice->id,
                    'whatsapp_message_id' => $whatsappMsg?->id,
                    'recipient_user_id' => $guardian->user_id,
                    'guardian_id' => $guardian->id,
                    'recipient_label' => $guardian->name,
                    'channel' => 'whatsapp',
                    'status' => $status,
                    'error_message' => $whatsappMsg?->error_message,
                ]);
                $dispatched++;
            }

            if (in_array('sms', $channels, true) && ! empty($guardian->phone)) {
                $this->fallback->sendSms($school, $guardian->phone, $notice->title.': '.$notice->body);
                NoticeDelivery::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'notice_id' => $notice->id,
                    'recipient_user_id' => $guardian->user_id,
                    'guardian_id' => $guardian->id,
                    'recipient_label' => $guardian->name,
                    'channel' => 'sms',
                    'status' => 'delivered',
                ]);
                $dispatched++;
            }

            if (in_array('app', $channels, true) && $guardian->user_id !== null) {
                NoticeDelivery::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'notice_id' => $notice->id,
                    'recipient_user_id' => $guardian->user_id,
                    'guardian_id' => $guardian->id,
                    'recipient_label' => $guardian->name,
                    'channel' => 'app',
                    'status' => 'delivered',
                ]);
                $dispatched++;
            }
        }

        foreach ($targets['users'] as $user) {
            /** @var User $user */
            if (in_array('whatsapp', $channels, true) && ! empty($user->phone)) {
                $msg = $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'notice_broadcast',
                    toPhone: $user->phone,
                    recipientName: $user->name,
                    variables: [$school->name, $notice->title, Str::limit($notice->body, 160)],
                    contextType: Notice::class,
                    contextId: $notice->id,
                );

                $msg?->refresh();
                NoticeDelivery::query()->withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'notice_id' => $notice->id,
                    'whatsapp_message_id' => $msg?->id,
                    'recipient_user_id' => $user->id,
                    'recipient_label' => $user->name,
                    'channel' => 'whatsapp',
                    'status' => $msg !== null ? $msg->status->value : 'queued',
                ]);
                $dispatched++;
            }
        }

        $notice->update([
            'status' => 'sent',
            'published_at' => $notice->published_at ?? now(),
        ]);

        $this->audit->log('notice.dispatched', $notice, newValues: ['dispatched_count' => $dispatched], schoolId: $school->id);

        return $dispatched;
    }

    public function retryFailedForNotice(Notice $notice): int
    {
        $failed = NoticeDelivery::query()
            ->withoutGlobalScopes()
            ->with('whatsappMessage')
            ->where('notice_id', $notice->id)
            ->where('status', 'failed')
            ->whereNotNull('whatsapp_message_id')
            ->get();

        $retried = 0;
        foreach ($failed as $delivery) {
            $msg = $delivery->whatsappMessage;
            if ($msg === null) {
                continue;
            }
            $this->whatsapp->deliverMessage($msg);
            $msg->refresh();
            $delivery->update([
                'status' => $msg->status->value,
                'error_message' => $msg->error_message,
            ]);
            $retried++;
        }

        return $retried;
    }

    /**
     * @return array{guardians: Collection<int, Guardian>, users: Collection<int, User>}
     */
    private function resolveRecipients(Notice $notice): array
    {
        $targetIds = $notice->target_ids_json ?? [];

        if ($notice->audience === 'staff') {
            $users = User::query()
                ->where('school_id', $notice->school_id)
                ->where('is_active', true)
                ->get();

            return ['guardians' => collect(), 'users' => $users];
        }

        if ($notice->audience === 'individual' && $targetIds !== []) {
            $users = User::query()
                ->where('school_id', $notice->school_id)
                ->whereIn('id', $targetIds)
                ->get();

            return ['guardians' => collect(), 'users' => $users];
        }

        $studentQuery = Student::query()
            ->withoutGlobalScopes()
            ->where('school_id', $notice->school_id)
            ->where('status', 'active');

        if ($notice->audience === 'class' && $targetIds !== []) {
            $studentQuery->whereIn('school_class_id', $targetIds);
        }

        $studentIds = $studentQuery->pluck('id');

        $guardians = Guardian::query()
            ->withoutGlobalScopes()
            ->where('school_id', $notice->school_id)
            ->whereIn('student_id', $studentIds)
            ->where('is_primary_contact', true)
            ->get()
            ->unique('phone_hash')
            ->values();

        return ['guardians' => $guardians, 'users' => collect()];
    }
}
