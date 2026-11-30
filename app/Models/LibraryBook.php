<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property string $title
 * @property string|null $author
 * @property string|null $isbn
 * @property string|null $publisher
 * @property string|null $category
 * @property int $total_copies
 * @property int $available_copies
 */
class LibraryBook extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'title',
        'author',
        'isbn',
        'publisher',
        'category',
        'total_copies',
        'available_copies',
    ];

    protected function casts(): array
    {
        return [
            'total_copies' => 'integer',
            'available_copies' => 'integer',
        ];
    }

    /** @return HasMany<LibraryIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(LibraryIssue::class, 'book_id');
    }
}
