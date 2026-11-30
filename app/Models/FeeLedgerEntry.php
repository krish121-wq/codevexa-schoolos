<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property int|null $invoice_id
 * @property int|null $payment_id
 * @property string $entry_type
 * @property float $amount
 * @property float $balance_after
 * @property string $narration
 * @property Carbon $created_at
 */
class FeeLedgerEntry extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    protected $fillable = [
        'school_id',
        'student_id',
        'invoice_id',
        'payment_id',
        'entry_type',
        'amount',
        'balance_after',
        'narration',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'balance_after' => 'float',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
