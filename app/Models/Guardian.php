<?php

namespace App\Models;

use App\Services\BlindIndexService;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property int|null $user_id
 * @property string $name
 * @property string $relation
 * @property string|null $phone_encrypted
 * @property string|null $phone_hash
 * @property string|null $email_encrypted
 * @property string|null $profession
 * @property string|null $address_encrypted
 * @property bool $is_primary_contact
 * @property bool $whatsapp_opt_in
 * @property Carbon|null $whatsapp_opt_in_at
 * @property Carbon|null $whatsapp_opted_out_at
 * @property-read string|null $phone
 */
class Guardian extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'user_id',
        'name',
        'relation',
        'phone_encrypted',
        'phone_hash',
        'email_encrypted',
        'profession',
        'address_encrypted',
        'is_primary_contact',
        'whatsapp_opt_in',
        'whatsapp_opt_in_at',
        'whatsapp_opted_out_at',
    ];

    protected $hidden = [
        'phone_encrypted',
        'email_encrypted',
        'address_encrypted',
        'phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'email_encrypted' => 'encrypted',
            'address_encrypted' => 'encrypted',
            'is_primary_contact' => 'boolean',
            'whatsapp_opt_in' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
            'whatsapp_opted_out_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function anonymizePii(): void
    {
        $this->name = 'ANONYMIZED GUARDIAN';
        $this->phone_encrypted = null;
        $this->phone_hash = null;
        $this->email_encrypted = null;
        $this->address_encrypted = null;
        $this->whatsapp_opt_in = false;
        $this->saveQuietly();
    }
}
