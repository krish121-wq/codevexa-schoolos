<?php

namespace App\Models;

use App\Services\BlindIndexService;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property string $applicant_name
 * @property string $class_applied_for
 * @property string|null $phone_encrypted
 * @property string|null $phone_hash
 * @property string|null $email_encrypted
 * @property string|null $source
 * @property string $stage
 * @property string|null $notes
 * @property int|null $assigned_to_id
 * @property Carbon|null $follow_up_at
 * @property-read string|null $phone
 */
class Enquiry extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'applicant_name',
        'class_applied_for',
        'phone_encrypted',
        'phone_hash',
        'email_encrypted',
        'source',
        'stage',
        'notes',
        'assigned_to_id',
        'follow_up_at',
    ];

    protected $hidden = [
        'phone_encrypted',
        'email_encrypted',
        'phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'email_encrypted' => 'encrypted',
            'follow_up_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function setPhone(?string $phone): void
    {
        $blind = app(BlindIndexService::class);
        $normalized = $blind->normalizePhone($phone);
        $this->phone_encrypted = $normalized;
        $this->phone_hash = $blind->hash($normalized);
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->phone_encrypted;
    }
}
