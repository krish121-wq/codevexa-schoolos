<?php

namespace App\Models;

use App\Enums\AdmissionStage;
use App\Services\BlindIndexService;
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
 * @property int|null $enquiry_id
 * @property int|null $academic_year_id
 * @property int|null $school_class_id
 * @property string $application_no
 * @property string $applicant_name
 * @property Carbon|null $dob
 * @property string|null $gender
 * @property string $class_applied_for
 * @property string|null $previous_school
 * @property string|null $previous_class
 * @property string|null $guardian_name
 * @property string $guardian_relation
 * @property string|null $guardian_phone_encrypted
 * @property string|null $guardian_phone_hash
 * @property string|null $guardian_email_encrypted
 * @property string|null $address_encrypted
 * @property array<int, array<string, mixed>>|null $documents_json
 * @property AdmissionStage $stage
 * @property string|null $review_notes
 * @property string|null $rejection_reason
 * @property Carbon|null $follow_up_at
 * @property Carbon|null $decision_at
 * @property int|null $decision_by_id
 * @property int|null $converted_student_id
 * @property-read string|null $guardian_phone
 */
class Admission extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'enquiry_id',
        'academic_year_id',
        'school_class_id',
        'application_no',
        'applicant_name',
        'dob',
        'gender',
        'class_applied_for',
        'previous_school',
        'previous_class',
        'guardian_name',
        'guardian_relation',
        'guardian_phone_encrypted',
        'guardian_phone_hash',
        'guardian_email_encrypted',
        'address_encrypted',
        'documents_json',
        'stage',
        'review_notes',
        'rejection_reason',
        'follow_up_at',
        'decision_at',
        'decision_by_id',
        'converted_student_id',
    ];

    protected $hidden = [
        'guardian_phone_encrypted',
        'guardian_email_encrypted',
        'address_encrypted',
        'guardian_phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'documents_json' => 'array',
            'guardian_phone_encrypted' => 'encrypted',
            'guardian_email_encrypted' => 'encrypted',
            'address_encrypted' => 'encrypted',
            'stage' => AdmissionStage::class,
            'follow_up_at' => 'datetime',
            'decision_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decisionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decision_by_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    /** @return HasMany<AdmissionStatusLog, $this> */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(AdmissionStatusLog::class);
    }

    public function setGuardianPhone(?string $phone): void
    {
        $blind = app(BlindIndexService::class);
        $normalized = $blind->normalizePhone($phone);
        $this->guardian_phone_encrypted = $normalized;
        $this->guardian_phone_hash = $blind->hash($normalized);
    }

    public function getGuardianPhoneAttribute(): ?string
    {
        return $this->guardian_phone_encrypted;
    }

    public function isConverted(): bool
    {
        return $this->stage === AdmissionStage::Enrolled && $this->converted_student_id !== null;
    }
}
