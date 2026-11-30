<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $payroll_run_id
 * @property int $staff_profile_id
 * @property float $gross_salary
 * @property float $deductions
 * @property float $net_salary
 * @property string $status
 * @property Carbon|null $paid_at
 * @property string|null $file_id
 */
class Payslip extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'payroll_run_id',
        'staff_profile_id',
        'gross_salary',
        'deductions',
        'net_salary',
        'status',
        'paid_at',
        'file_id',
    ];

    protected function casts(): array
    {
        return [
            'gross_salary' => 'float',
            'deductions' => 'float',
            'net_salary' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PayrollRun, $this> */
    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }
}
