<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property string $employee_code
 * @property string $designation
 * @property string|null $department
 * @property string|null $qualification
 * @property Carbon|null $joining_date
 * @property float $base_salary
 * @property float $allowances
 * @property float $deductions
 * @property string|null $bank_account_encrypted
 * @property string|null $ifsc_code
 * @property bool $is_active
 */
class StaffProfile extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'user_id',
        'employee_code',
        'designation',
        'department',
        'qualification',
        'joining_date',
        'base_salary',
        'allowances',
        'deductions',
        'bank_account_encrypted',
        'ifsc_code',
        'is_active',
    ];

    protected $hidden = ['bank_account_encrypted'];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'base_salary' => 'float',
            'allowances' => 'float',
            'deductions' => 'float',
            'bank_account_encrypted' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function netPay(): float
    {
        return max(0.0, round($this->base_salary + $this->allowances - $this->deductions, 2));
    }
}
