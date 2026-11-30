<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $student_name
 * @property string $class_name
 * @property string $academic_year
 * @property float $percentage
 * @property string|null $rank_label
 * @property string|null $photo_path
 * @property bool $is_active
 */
class CmsTopper extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_name',
        'class_name',
        'academic_year',
        'percentage',
        'rank_label',
        'photo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
