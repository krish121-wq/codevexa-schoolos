<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property string $type
 * @property string $certificate_no
 * @property string $verification_hash
 * @property array<string, mixed>|null $payload_json
 * @property int|null $issued_by_id
 * @property Carbon $issued_at
 * @property string|null $file_id
 */
class Certificate extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'type',
        'certificate_no',
        'verification_hash',
        'payload_json',
        'issued_by_id',
        'issued_at',
        'file_id',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }
}
