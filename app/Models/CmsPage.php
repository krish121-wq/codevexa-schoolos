<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $slug
 * @property string $title
 * @property array<string, mixed>|null $content_json
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_published
 */
class CmsPage extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'slug',
        'title',
        'content_json',
        'meta_title',
        'meta_description',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
            'is_published' => 'boolean',
        ];
    }
}
