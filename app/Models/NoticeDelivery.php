<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $notice_id
 * @property int|null $whatsapp_message_id
 * @property int|null $recipient_user_id
 * @property int|null $guardian_id
 * @property string|null $recipient_label
 * @property string $channel
 * @property string $status
 * @property string|null $error_message
 * @property Carbon|null $read_at
 */
class NoticeDelivery extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'notice_id',
        'whatsapp_message_id',
        'recipient_user_id',
        'guardian_id',
        'recipient_label',
        'channel',
        'status',
        'error_message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Notice, $this> */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    /** @return BelongsTo<WhatsAppMessage, $this> */
    public function whatsappMessage(): BelongsTo
    {
        return $this->belongsTo(WhatsAppMessage::class, 'whatsapp_message_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
