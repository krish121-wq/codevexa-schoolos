<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property Carbon $date
 * @property string $status
 * @property string|null $in_time
 * @property string|null $out_time
 * @property string|null $note
 */
class StaffAttendance extends Model
{
    use BelongsToSchool;

    protected $table = 'staff_attendance';

    protected $fillable = [
        'school_id',
        'user_id',
        'date',
        'status',
        'in_time',
        'out_time',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
