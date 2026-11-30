<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $submitted_by_id
 * @property int|null $student_id
 * @property string $category
 * @property string $subject
 * @property string $message
 * @property string $status
 * @property int|null $assigned_to_id
 * @property string|null $resolution_notes
 * @property Carbon|null $resolved_at
 */
class FeedbackTicket extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'submitted_by_id',
        'student_id',
        'category',
        'subject',
        'message',
        'status',
        'assigned_to_id',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
