<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $invoice_id
 * @property int $fee_head_id
 * @property string|null $description
 * @property float $amount
 * @property float $discount_amount
 */
class FeeLineItem extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'invoice_id',
        'fee_head_id',
        'description',
        'amount',
        'discount_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'discount_amount' => 'float',
        ];
    }

    /** @return BelongsTo<FeeInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'invoice_id');
    }

    /** @return BelongsTo<FeeHead, $this> */
    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }
}
