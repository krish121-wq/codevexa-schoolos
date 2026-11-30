<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property int $school_class_id
 * @property Carbon $date
 * @property string $session
 * @property Carbon|null $marked_at
 * @property Carbon|null $locked_at
 * @property int|null $locked_by_id
 * @property bool $absence_alerts_sent
 */
class AttendanceRegister extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'school_class_id',
        'date',
        'session',
        'marked_at',
        'locked_at',
        'locked_by_id',
        'absence_alerts_sent',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'marked_at' => 'datetime',
            'locked_at' => 'datetime',
            'absence_alerts_sent' => 'boolean',
        ];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return HasMany<AttendanceEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(AttendanceEntry::class, 'register_id');
    }

    public function isLocked(?School $school = null): bool
    {
        if ($this->locked_at !== null) {
            return true;
        }

        if ($school !== null && $this->marked_at !== null && $school->attendance_edit_window_minutes > 0) {
            return $this->marked_at->copy()->addMinutes($school->attendance_edit_window_minutes)->isPast();
        }

        return false;
    }
}
