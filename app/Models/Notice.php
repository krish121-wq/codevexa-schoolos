<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $created_by_id
 * @property string $title
 * @property string $body
 * @property string|null $attachment_path
 * @property string $audience
 * @property array<int, int|string>|null $target_ids_json
 * @property array<int, string>|null $channels_json
 * @property bool $is_emergency
 * @property string $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $published_at
 */
class Notice extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id',
        'created_by_id',
        'title',
        'body',
        'attachment_path',
        'audience',
        'target_ids_json',
        'channels_json',
        'is_emergency',
        'status',
        'scheduled_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'target_ids_json' => 'array',
            'channels_json' => 'array',
            'is_emergency' => 'boolean',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /** @return HasMany<NoticeDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(NoticeDelivery::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }
}
