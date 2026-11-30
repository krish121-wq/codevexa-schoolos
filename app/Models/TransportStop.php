<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $route_id
 * @property string $name
 * @property string|null $pickup_time
 * @property string|null $drop_time
 * @property int $sort_order
 */
class TransportStop extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'route_id',
        'name',
        'pickup_time',
        'drop_time',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsTo<TransportRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }
}
