<?php

namespace App\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('school_id') !== null) {
                return;
            }

            $schoolId = app(TenantContext::class)->id();
            if ($schoolId === null) {
                throw new RuntimeException(sprintf(
                    'Cannot create tenant-scoped model [%s] without an active school_id.',
                    $model::class
                ));
            }

            $model->setAttribute('school_id', $schoolId);
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForSchool(Builder $query, School|int $school): Builder
    {
        $schoolId = $school instanceof School ? $school->id : $school;

        return $query->withoutGlobalScope(SchoolScope::class)
            ->where($this->qualifyColumn('school_id'), $schoolId);
    }
}
