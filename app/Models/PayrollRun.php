<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property string $month_label
 * @property float $total_payout
 * @property string $status
 * @property int|null $processed_by_id
 * @property Carbon|null $processed_at
 */
class PayrollRun extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'month_label',
        'total_payout',
        'status',
        'processed_by_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_payout' => 'float',
            'processed_at' => 'datetime',
        ];
    }

    /** @return HasMany<Payslip, $this> */
    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }
}
