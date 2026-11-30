<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property int|null $school_class_id
 * @property int|null $user_id
 * @property string $admission_no
 * @property int|null $roll_no
 * @property string $full_name
 * @property Carbon|null $dob
 * @property string|null $gender
 * @property string|null $blood_group
 * @property string|null $photo_path
 * @property string|null $house
 * @property string|null $previous_school
 * @property string|null $address_encrypted
 * @property string|null $health_notes_encrypted
 * @property string $status
 * @property Carbon|null $dpdp_consent_at
 * @property Carbon|null $dpdp_erasure_requested_at
 */
class Student extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'school_class_id',
        'user_id',
        'admission_no',
        'roll_no',
        'full_name',
        'dob',
        'gender',
        'blood_group',
        'photo_path',
        'house',
        'previous_school',
        'address_encrypted',
        'health_notes_encrypted',
        'status',
        'dpdp_consent_at',
        'dpdp_erasure_requested_at',
    ];

    protected $hidden = [
        'address_encrypted',
        'health_notes_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'roll_no' => 'integer',
            'dpdp_consent_at' => 'datetime',
            'dpdp_erasure_requested_at' => 'datetime',
            'address_encrypted' => 'encrypted',
            'health_notes_encrypted' => 'encrypted',
        ];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Guardian, $this> */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    /** @return HasMany<GuardianConsent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(GuardianConsent::class);
    }

    /** @return HasMany<FeeInvoice, $this> */
    public function feeInvoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }

    /** @return HasMany<AttendanceEntry, $this> */
    public function attendanceEntries(): HasMany
    {
        return $this->hasMany(AttendanceEntry::class);
    }

    /** @return HasMany<ExamResult, $this> */
    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function primaryGuardian(): ?Guardian
    {
        return $this->guardians->firstWhere('is_primary_contact', true)
            ?? $this->guardians->first();
    }

    public function anonymizePii(): void
    {
        $this->full_name = 'ANONYMIZED-'.$this->id;
        $this->dob = null;
        $this->photo_path = null;
        $this->address_encrypted = null;
        $this->health_notes_encrypted = null;
        $this->status = 'erased';
        $this->dpdp_erasure_requested_at = now();
        $this->saveQuietly();
    }
}
