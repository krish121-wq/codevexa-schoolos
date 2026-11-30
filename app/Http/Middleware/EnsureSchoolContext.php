<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolContext
{
    public function __construct(
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenant->hasSchool()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Active school tenant context is required.'], 404);
            }

            if ($request->user()?->isSuperAdmin()) {
                return redirect()->route('super-admin.dashboard')
                    ->with('warning', __('Select or impersonate a school first.'));
            }

            abort(404, 'School workspace not found.');
        }

        return $next($request);
    }
}
