<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $exam_subject_id
 * @property int $student_id
 * @property float|null $theory_marks
 * @property float|null $practical_marks
 * @property float|null $marks_obtained
 * @property string|null $grade
 * @property float|null $grade_points
 * @property string|null $remarks
 * @property bool $is_absent
 * @property int|null $entered_by_id
 */
class MarkEntry extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_subject_id',
        'student_id',
        'theory_marks',
        'practical_marks',
        'marks_obtained',
        'grade',
        'grade_points',
        'remarks',
        'is_absent',
        'entered_by_id',
    ];

    protected function casts(): array
    {
        return [
            'theory_marks' => 'float',
            'practical_marks' => 'float',
            'marks_obtained' => 'float',
            'grade_points' => 'float',
            'is_absent' => 'boolean',
        ];
    }

    /** @return BelongsTo<ExamSubject, $this> */
    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
