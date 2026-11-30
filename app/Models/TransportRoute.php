<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string|null $vehicle_no
 * @property string|null $driver_name
 * @property string|null $driver_phone_encrypted
 * @property float $fee_amount
 * @property bool $is_active
 */
class TransportRoute extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'vehicle_no',
        'driver_name',
        'driver_phone_encrypted',
        'fee_amount',
        'is_active',
    ];

    protected $hidden = ['driver_phone_encrypted'];

    protected function casts(): array
    {
        return [
            'driver_phone_encrypted' => 'encrypted',
            'fee_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<TransportStop, $this> */
    public function stops(): HasMany
    {
        return $this->hasMany(TransportStop::class, 'route_id')->orderBy('sort_order');
    }

    /** @return HasMany<StudentTransport, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(StudentTransport::class, 'route_id');
    }
}
