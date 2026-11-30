<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property int $school_class_id
 * @property int $fee_head_id
 * @property float $amount
 * @property int $due_day
 * @property Carbon|null $due_date
 * @property int $late_fee_grace_days
 * @property float $late_fee_per_day
 */
class FeeStructure extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'school_class_id',
        'fee_head_id',
        'amount',
        'due_day',
        'due_date',
        'late_fee_grace_days',
        'late_fee_per_day',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'due_day' => 'integer',
            'due_date' => 'date',
            'late_fee_grace_days' => 'integer',
            'late_fee_per_day' => 'float',
        ];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<FeeHead, $this> */
    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
