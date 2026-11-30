<?php

namespace App\Jobs\Middleware;

use App\Models\School;
use App\Support\TenantContext;
use Closure;

class RestoreTenantContext
{
    public function handle(object $job, Closure $next): void
    {
        $schoolId = property_exists($job, 'schoolId') ? $job->schoolId : null;

        if (! is_int($schoolId)) {
            $next($job);

            return;
        }

        $school = School::query()->find($schoolId);
        app(TenantContext::class)->runAs($school, static function () use ($next, $job): void {
            $next($job);
        });
    }
}
