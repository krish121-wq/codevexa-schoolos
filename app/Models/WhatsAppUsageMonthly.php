<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $year_month
 * @property int $sent_count
 * @property int $failed_count
 */
class WhatsAppUsageMonthly extends Model
{
    use BelongsToSchool;

    protected $table = 'whatsapp_usage_monthly';

    protected $fillable = [
        'school_id',
        'year_month',
        'sent_count',
        'failed_count',
    ];

    protected function casts(): array
    {
        return [
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }
}
