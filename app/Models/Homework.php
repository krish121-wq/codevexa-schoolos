<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $school_class_id
 * @property int $subject_id
 * @property int $assigned_by_id
 * @property string $title
 * @property string|null $description
 * @property string|null $attachment_path
 * @property Carbon $due_date
 */
class Homework extends Model
{
    use BelongsToSchool;

    protected $table = 'homework';

    protected $fillable = [
        'school_id',
        'school_class_id',
        'subject_id',
        'assigned_by_id',
        'title',
        'description',
        'attachment_path',
        'due_date',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }
}
