<?php

namespace App\Models;

use App\Services\BlindIndexService;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string|null $email_encrypted
 * @property string|null $phone_encrypted
 * @property string|null $phone_hash
 * @property string|null $subject
 * @property string $message
 * @property string|null $ip_address
 * @property bool $is_read
 * @property-read string|null $phone
 */
class ContactEnquiry extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'email_encrypted',
        'phone_encrypted',
        'phone_hash',
        'subject',
        'message',
        'ip_address',
        'is_read',
    ];

    protected $hidden = [
        'email_encrypted',
        'phone_encrypted',
        'phone_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_encrypted' => 'encrypted',
            'phone_encrypted' => 'encrypted',
            'is_read' => 'boolean',
        ];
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
