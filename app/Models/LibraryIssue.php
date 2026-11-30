<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $book_id
 * @property int|null $issued_to_id
 * @property int|null $student_id
 * @property Carbon $issued_date
 * @property Carbon $due_date
 * @property Carbon|null $returned_date
 * @property float $fine_amount
 * @property bool $fine_paid
 */
class LibraryIssue extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'book_id',
        'issued_to_id',
        'student_id',
        'issued_date',
        'due_date',
        'returned_date',
        'fine_amount',
        'fine_paid',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'due_date' => 'date',
            'returned_date' => 'date',
            'fine_amount' => 'float',
            'fine_paid' => 'boolean',
        ];
    }

    /** @return BelongsTo<LibraryBook, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    /** @return BelongsTo<User, $this> */
    public function issuedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_to_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
