<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $school_class_id
 * @property int $subject_id
 * @property int|null $teacher_id
 * @property int $day_of_week
 * @property int $period_no
 * @property string $start_time
 * @property string $end_time
 * @property string|null $room
 */
class TimetableSlot extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'school_class_id',
        'subject_id',
        'teacher_id',
        'day_of_week',
        'period_no',
        'start_time',
        'end_time',
        'room',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'period_no' => 'integer',
        ];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
