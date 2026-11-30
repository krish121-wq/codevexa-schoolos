<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $student_id
 * @property int $route_id
 * @property int|null $stop_id
 */
class StudentTransport extends Model
{
    use BelongsToSchool;

    protected $table = 'student_transport';

    protected $fillable = [
        'school_id',
        'student_id',
        'route_id',
        'stop_id',
    ];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<TransportRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    /** @return BelongsTo<TransportStop, $this> */
    public function stop(): BelongsTo
    {
        return $this->belongsTo(TransportStop::class, 'stop_id');
    }
}
