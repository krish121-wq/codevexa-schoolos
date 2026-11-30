<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string $category
 * @property string $type
 * @property float $value
 * @property array<int, int>|null $applicable_heads_json
 * @property bool $is_active
 */
class FeeDiscount extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'category',
        'type',
        'value',
        'applicable_heads_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'applicable_heads_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
