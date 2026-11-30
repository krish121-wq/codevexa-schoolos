<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $register_id
 * @property int $student_id
 * @property AttendanceStatus $status
 * @property int|null $marked_by_id
 * @property Carbon|null $marked_at
 * @property string|null $note
 */
class AttendanceEntry extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'register_id',
        'student_id',
        'status',
        'marked_by_id',
        'marked_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'marked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AttendanceRegister, $this> */
    public function register(): BelongsTo
    {
        return $this->belongsTo(AttendanceRegister::class, 'register_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
