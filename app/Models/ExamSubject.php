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
 * @property int $exam_id
 * @property int $subject_id
 * @property int $school_class_id
 * @property float $max_marks
 * @property float $passing_marks
 * @property float|null $theory_max
 * @property float|null $practical_max
 * @property Carbon|null $date
 * @property string|null $start_time
 */
class ExamSubject extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'subject_id',
        'school_class_id',
        'max_marks',
        'passing_marks',
        'theory_max',
        'practical_max',
        'date',
        'start_time',
    ];

    protected function casts(): array
    {
        return [
            'max_marks' => 'float',
            'passing_marks' => 'float',
            'theory_max' => 'float',
            'practical_max' => 'float',
            'date' => 'date',
        ];
    }

    /** @return BelongsTo<ExamSchedule, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return HasMany<MarkEntry, $this> */
    public function markEntries(): HasMany
    {
        return $this->hasMany(MarkEntry::class);
    }
}
