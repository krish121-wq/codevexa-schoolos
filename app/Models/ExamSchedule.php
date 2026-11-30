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
 * @property int $academic_year_id
 * @property int|null $grading_scale_id
 * @property string $name
 * @property string|null $term_name
 * @property string $type
 * @property Carbon $start_date
 * @property Carbon $end_date
 */
class ExamSchedule extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'grading_scale_id',
        'name',
        'term_name',
        'type',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<GradingScale, $this> */
    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class);
    }

    /** @return HasMany<ExamSubject, $this> */
    public function examSubjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class, 'exam_id');
    }

    /** @return HasMany<ResultPublication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(ResultPublication::class, 'exam_id');
    }
}
