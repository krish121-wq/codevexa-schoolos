<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $title
 * @property string|null $description
 * @property string|null $image_path
 * @property Carbon $event_date
 * @property string|null $event_time
 * @property string|null $venue
 * @property string $type
 * @property bool $is_published
 */
class CmsEvent extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'description',
        'image_path',
        'event_date',
        'event_time',
        'venue',
        'type',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_published' => 'boolean',
        ];
    }
}
