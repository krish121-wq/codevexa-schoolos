<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property int $discount_id
 * @property int|null $applied_by_id
 */
class StudentFeeDiscount extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'discount_id',
        'applied_by_id',
    ];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<FeeDiscount, $this> */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(FeeDiscount::class, 'discount_id');
    }
}
