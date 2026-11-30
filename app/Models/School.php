<?php

namespace App\Models;

use App\Enums\SchoolStatus;
use App\Services\BlindIndexService;
use App\Traits\LogsAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property SchoolStatus $status
 * @property array<int, int>|null $fee_reminder_days_json
 * @property array<string, int|float>|null $late_fee_rule_json
 * @property array<int, string>|null $working_days_json
 * @property-read string|null $phone
 */
class School extends Model
{
    use HasFactory, LogsAudit, SoftDeletes;

    protected $fillable = [
        'plan_id',
        'name',
        'slug',
        'custom_domain',
        'admission_prefix',
        'tagline',
        'email',
        'phone_encrypted',
        'phone_hash',
        'address',
        'city',
        'state',
        'pincode',
        'logo_path',
        'favicon_path',
        'primary_color',
        'accent_color',
        'timezone',
        'default_locale',
        'academic_year_label',
        'working_days_json',
        'attendance_cutoff_time',
        'attendance_edit_window_minutes',
        'whatsapp_driver',
        'whatsapp_phone_number_id',
        'whatsapp_business_account_id',
        'whatsapp_access_token',
        'whatsapp_app_secret',
        'whatsapp_verify_token',
        'razorpay_key_id',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
        'fee_reminder_days_json',
        'late_fee_rule_json',
        'data_retention_days',
        'status',
        'is_demo',
        'suspended_at',
        'suspension_reason',
    ];

    protected $hidden = [
        'whatsapp_access_token',
        'whatsapp_app_secret',
        'whatsapp_verify_token',
        'razorpay_key_secret',
        'razorpay_webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'phone_encrypted' => 'encrypted',
            'working_days_json' => 'array',
            'attendance_edit_window_minutes' => 'integer',
            'whatsapp_access_token' => 'encrypted',
            'whatsapp_app_secret' => 'encrypted',
            'whatsapp_verify_token' => 'encrypted',
            'razorpay_key_secret' => 'encrypted',
            'razorpay_webhook_secret' => 'encrypted',
            'fee_reminder_days_json' => 'array',
            'late_fee_rule_json' => 'array',
            'data_retention_days' => 'integer',
            'status' => SchoolStatus::class,
            'is_demo' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<SchoolModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(SchoolModule::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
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

    public function hasModule(string $moduleKey): bool
    {
        $override = $this->modules()->withoutGlobalScopes()
            ->where('module_key', $moduleKey)
            ->first();

        if ($override !== null) {
            return $override->is_enabled;
        }

        if ($this->plan !== null) {
            return $this->plan->hasFeature($moduleKey);
        }

        return true;
    }

    public function isSuspended(): bool
    {
        return $this->status === SchoolStatus::Suspended;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(static fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2));

        return implode('', $letters) ?: 'SC';
    }
}
