<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $phone_hash
 * @property Carbon $opted_out_at
 */
class WhatsAppOptOut extends Model
{
    use BelongsToSchool;

    protected $table = 'whatsapp_opt_outs';

    protected $fillable = [
        'school_id',
        'phone_hash',
        'opted_out_at',
    ];

    protected function casts(): array
    {
        return [
            'opted_out_at' => 'datetime',
        ];
    }
}
