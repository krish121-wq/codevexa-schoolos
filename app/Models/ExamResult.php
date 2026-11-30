<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $exam_id
 * @property int $student_id
 * @property int $school_class_id
 * @property float $total_obtained
 * @property float $total_max
 * @property float $percentage
 * @property string|null $overall_grade
 * @property int|null $class_rank
 * @property string $result_status
 * @property array<string, string>|null $co_scholastic_json
 * @property string|null $teacher_remarks
 * @property string|null $report_card_file_id
 */
class ExamResult extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id',
        'exam_id',
        'student_id',
        'school_class_id',
        'total_obtained',
        'total_max',
        'percentage',
        'overall_grade',
        'class_rank',
        'result_status',
        'co_scholastic_json',
        'teacher_remarks',
        'report_card_file_id',
    ];

    protected function casts(): array
    {
        return [
            'total_obtained' => 'float',
            'total_max' => 'float',
            'percentage' => 'float',
            'class_rank' => 'integer',
            'co_scholastic_json' => 'array',
        ];
    }

    /** @return BelongsTo<ExamSchedule, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
