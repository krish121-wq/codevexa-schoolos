<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $payment_id
 * @property float $amount
 * @property string $reason
 * @property string|null $gateway_refund_id
 * @property int|null $refunded_by_id
 * @property Carbon $refunded_at
 */
class FeeRefund extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'payment_id',
        'amount',
        'reason',
        'gateway_refund_id',
        'refunded_by_id',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FeePayment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'payment_id');
    }
}
