<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property array<int, array{min: int|float, max: int|float, grade: string, points: int|float, is_pass?: bool}> $ranges_json
 * @property bool $is_default
 */
class GradingScale extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'ranges_json',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'ranges_json' => 'array',
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return array{grade: string, points: float}
     */
    public function gradeForPercentage(float $percentage): array
    {
        foreach ($this->ranges_json as $band) {
            if ($percentage >= (float) $band['min'] && $percentage <= (float) $band['max']) {
                return [
                    'grade' => (string) $band['grade'],
                    'points' => (float) $band['points'],
                ];
            }
        }

        return ['grade' => 'E', 'points' => 0.0];
    }
}
