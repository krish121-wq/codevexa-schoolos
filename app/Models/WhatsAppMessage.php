<?php

namespace App\Models;

use App\Enums\WhatsAppMessageStatus;
use App\Services\BlindIndexService;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $template_id
 * @property string|null $rule_event_key
 * @property string $driver
 * @property string $direction
 * @property string|null $recipient_phone_hash
 * @property string|null $recipient_phone_encrypted
 * @property string|null $recipient_name
 * @property string|null $context_type
 * @property int|null $context_id
 * @property array<int|string, string>|null $variables_json
 * @property string|null $rendered_body
 * @property WhatsAppMessageStatus $status
 * @property string|null $meta_message_id
 * @property string|null $error_message
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $read_at
 * @property int $attempts
 * @property-read string|null $recipient_phone
 */
class WhatsAppMessage extends Model
{
    use BelongsToSchool;

    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'school_id',
        'template_id',
        'rule_event_key',
        'driver',
        'direction',
        'recipient_phone_hash',
        'recipient_phone_encrypted',
        'recipient_name',
        'context_type',
        'context_id',
        'variables_json',
        'rendered_body',
        'status',
        'meta_message_id',
        'error_message',
        'sent_at',
        'delivered_at',
        'read_at',
        'attempts',
    ];

    protected $hidden = ['recipient_phone_encrypted', 'recipient_phone_hash'];

    protected function casts(): array
    {
        return [
            'variables_json' => 'array',
            'recipient_phone_encrypted' => 'encrypted',
            'status' => WhatsAppMessageStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /** @return BelongsTo<WhatsAppTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'template_id');
    }

    public function setRecipientPhone(?string $phone): void
    {
        $blind = app(BlindIndexService::class);
        $normalized = $blind->normalizePhone($phone);
        $this->recipient_phone_encrypted = $normalized;
        $this->recipient_phone_hash = $blind->hash($normalized);
    }

    public function getRecipientPhoneAttribute(): ?string
    {
        return $this->recipient_phone_encrypted;
    }
}
