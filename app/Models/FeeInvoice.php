<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property int $academic_year_id
 * @property string $invoice_no
 * @property string|null $billing_period
 * @property float $total_amount
 * @property float $discount_amount
 * @property float $late_fee_amount
 * @property float $net_amount
 * @property float $paid_amount
 * @property Carbon|null $issue_date
 * @property Carbon $due_date
 * @property InvoiceStatus $status
 * @property string|null $payment_link_token
 * @property Carbon|null $last_reminded_at
 */
class FeeInvoice extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id',
        'student_id',
        'academic_year_id',
        'invoice_no',
        'billing_period',
        'total_amount',
        'discount_amount',
        'late_fee_amount',
        'net_amount',
        'paid_amount',
        'issue_date',
        'due_date',
        'status',
        'payment_link_token',
        'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
            'discount_amount' => 'float',
            'late_fee_amount' => 'float',
            'net_amount' => 'float',
            'paid_amount' => 'float',
            'issue_date' => 'date',
            'due_date' => 'date',
            'status' => InvoiceStatus::class,
            'last_reminded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return HasMany<FeeLineItem, $this> */
    public function lineItems(): HasMany
    {
        return $this->hasMany(FeeLineItem::class, 'invoice_id');
    }

    /** @return HasMany<FeePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class, 'invoice_id');
    }

    public function balanceDue(): float
    {
        return max(0.0, round($this->net_amount - $this->paid_amount, 2));
    }
}
