<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $invoice_id
 * @property int $reminder_offset_days
 * @property string $channel
 * @property Carbon $sent_at
 * @property string|null $message_id
 */
class FeeReminderLog extends Model
{
    use BelongsToSchool;

    protected $table = 'fee_reminders_log';

    protected $fillable = [
        'school_id',
        'invoice_id',
        'reminder_offset_days',
        'channel',
        'sent_at',
        'message_id',
    ];

    protected function casts(): array
    {
        return [
            'reminder_offset_days' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FeeInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'invoice_id');
    }
}
