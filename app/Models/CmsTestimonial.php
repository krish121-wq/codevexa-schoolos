<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $author_name
 * @property string|null $author_role
 * @property string|null $photo_path
 * @property string $content
 * @property int $rating
 * @property bool $is_active
 */
class CmsTestimonial extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'author_name',
        'author_role',
        'photo_path',
        'content',
        'rating',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
