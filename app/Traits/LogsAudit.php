<?php

namespace App\Traits;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

trait LogsAudit
{
    public static function bootLogsAudit(): void
    {
        static::created(function (Model $model): void {
            app(AuditService::class)->log(
                event: strtolower(class_basename($model)).'.created',
                auditable: $model,
                newValues: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            $dirty = $model->getDirty();
            if ($dirty === []) {
                return;
            }

            $old = [];
            foreach (array_keys($dirty) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            app(AuditService::class)->log(
                event: strtolower(class_basename($model)).'.updated',
                auditable: $model,
                oldValues: $old,
                newValues: $dirty,
            );
        });

        static::deleted(function (Model $model): void {
            app(AuditService::class)->log(
                event: strtolower(class_basename($model)).'.deleted',
                auditable: $model,
                oldValues: $model->getOriginal(),
            );
        });
    }
}
