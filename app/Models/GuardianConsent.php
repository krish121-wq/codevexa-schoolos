<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $guardian_id
 * @property int $student_id
 * @property string $purpose
 * @property string $policy_version
 * @property bool $granted
 * @property string|null $ip_address
 * @property Carbon|null $granted_at
 * @property Carbon|null $revoked_at
 */
class GuardianConsent extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'guardian_id',
        'student_id',
        'purpose',
        'policy_version',
        'granted',
        'ip_address',
        'granted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Guardian, $this> */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
