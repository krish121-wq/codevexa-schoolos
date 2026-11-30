<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $invoice_id
 * @property int $student_id
 * @property float $amount
 * @property string $payment_mode
 * @property string|null $razorpay_order_id
 * @property string|null $razorpay_payment_id
 * @property string|null $razorpay_signature
 * @property string|null $cheque_no
 * @property string|null $bank_name
 * @property string|null $reference_no
 * @property string $status
 * @property string|null $receipt_no
 * @property string|null $receipt_path
 * @property int|null $collected_by_id
 * @property Carbon $paid_at
 */
class FeePayment extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id',
        'invoice_id',
        'student_id',
        'amount',
        'payment_mode',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'cheque_no',
        'bank_name',
        'reference_no',
        'status',
        'receipt_no',
        'receipt_path',
        'collected_by_id',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FeeInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'invoice_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by_id');
    }

    /** @return HasMany<FeeRefund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(FeeRefund::class, 'payment_id');
    }
}
