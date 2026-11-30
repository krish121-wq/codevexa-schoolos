<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $image_path
 * @property string|null $cta_text
 * @property string|null $cta_url
 * @property int $sort_order
 * @property bool $is_active
 */
class CmsBanner extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'subtitle',
        'image_path',
        'cta_text',
        'cta_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
