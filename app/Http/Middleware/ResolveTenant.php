<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('super-admin', 'super-admin/*', 'up')) {
            $this->tenant->clear();
            View::share('currentSchool', null);
            View::share('brandCssVariables', $this->tenant->cssVariables());

            return $next($request);
        }

        $school = $this->resolveSchool($request);

        if ($school !== null) {
            if ($request->user() !== null && ! $request->user()->isSuperAdmin() && $request->user()->school_id !== $school->id) {
                abort(403, 'Cross-tenant access denied.');
            }

            if ($school->isSuspended()) {
                return response()->view('errors.school-suspended', ['school' => $school], 503);
            }
        }

        $this->tenant->setSchool($school);
        View::share('currentSchool', $school);
        View::share('brandCssVariables', $this->tenant->cssVariables());

        return $next($request);
    }

    private function resolveSchool(Request $request): ?School
    {
        $host = strtolower($request->getHost());
        $centralDomains = array_map('strtolower', (array) config('schoolos.central_domains', []));

        // 1. Custom domain resolution
        if (! in_array($host, $centralDomains, true)) {
            $byCustomDomain = School::query()
                ->with('plan')
                ->where('custom_domain', $host)
                ->first();

            if ($byCustomDomain !== null) {
                return $byCustomDomain;
            }

            // 2. Subdomain resolution ({slug}.base_domain)
            $baseDomain = strtolower((string) config('schoolos.base_domain', 'schoolos.local'));
            if ($baseDomain !== '' && str_ends_with($host, '.'.$baseDomain)) {
                $slug = substr($host, 0, -strlen('.'.$baseDomain));
                if ($slug !== '' && ! str_contains($slug, '.')) {
                    return School::query()
                        ->with('plan')
                        ->where('slug', $slug)
                        ->first();
                }
            }
        }

        // 3. Authenticated user's assigned school (for central/localhost sessions)
        $user = $request->user();
        if ($user !== null && $user->school_id !== null) {
            return School::query()->with('plan')->find($user->school_id);
        }

        // 4. Local / Demo query or session switcher (?school=slug)
        if (app()->environment('local', 'testing') || config('schoolos.demo_mode')) {
            $requestedSlug = $request->query('school');
            if (is_string($requestedSlug) && $requestedSlug !== '') {
                $school = School::query()->with('plan')->where('slug', $requestedSlug)->first();
                if ($school !== null) {
                    if ($request->hasSession()) {
                        $request->session()->put('tenant_slug', $school->slug);
                    }

                    return $school;
                }
            }

            if ($request->hasSession() && is_string($sessionSlug = $request->session()->get('tenant_slug'))) {
                $school = School::query()->with('plan')->where('slug', $sessionSlug)->first();
                if ($school !== null) {
                    return $school;
                }
            }
        }

        // 5. Default demo school fallback when APP_DEMO_MODE=true
        if (config('schoolos.demo_mode')) {
            return School::query()
                ->with('plan')
                ->where('slug', (string) config('schoolos.demo_school_slug', 'green-valley'))
                ->first();
        }

        return null;
    }
}
