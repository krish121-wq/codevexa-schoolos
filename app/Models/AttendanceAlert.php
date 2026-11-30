<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property Carbon $alert_date
 * @property int|null $whatsapp_message_id
 * @property Carbon $sent_at
 */
class AttendanceAlert extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'alert_date',
        'whatsapp_message_id',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'alert_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
