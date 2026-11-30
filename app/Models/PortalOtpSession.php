<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $phone_hash
 * @property string $otp_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
class PortalOtpSession extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'phone_hash',
        'otp_hash',
        'attempts',
        'expires_at',
        'used_at',
    ];

    protected $hidden = ['otp_hash'];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
