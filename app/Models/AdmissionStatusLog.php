<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $admission_id
 * @property string|null $from_stage
 * @property string $to_stage
 * @property string|null $remarks
 * @property int|null $changed_by_id
 * @property Carbon $created_at
 */
class AdmissionStatusLog extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    protected $fillable = [
        'school_id',
        'admission_id',
        'from_stage',
        'to_stage',
        'remarks',
        'changed_by_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Admission, $this> */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_id');
    }
}
