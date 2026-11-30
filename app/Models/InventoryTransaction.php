<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $item_id
 * @property string $type
 * @property int $quantity
 * @property string|null $notes
 * @property int|null $performed_by_id
 */
class InventoryTransaction extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'item_id',
        'type',
        'quantity',
        'notes',
        'performed_by_id',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }
}
