<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id_a
 * @property int $student_id_b
 */
class SiblingLink extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id_a',
        'student_id_b',
    ];

    /** @return BelongsTo<Student, $this> */
    public function studentA(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id_a');
    }

    /** @return BelongsTo<Student, $this> */
    public function studentB(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id_b');
    }
}
