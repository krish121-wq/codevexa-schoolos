<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (! $this->tenant->isModuleEnabled($moduleKey)) {
            abort(403, "The [{$moduleKey}] module is not enabled for this school plan.");
        }

        return $next($request);
    }
}
