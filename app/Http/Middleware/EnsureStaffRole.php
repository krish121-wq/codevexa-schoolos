<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated user has a staff/admin role and is NOT a portal-only
 * parent or student. Protects the entire admin back-office from portal users.
 */
class EnsureStaffRole
{
    /**
     * Roles allowed to enter the admin back-office.
     * These must match the actual role names from SystemRole enum
     * and any custom roles a school creates (which are not 'Parent' or 'Student').
     * We exclude portal-only roles rather than whitelist every staff role,
     * so custom roles created by school admins also work.
     */
    private const PORTAL_ONLY_ROLES = [
        'Parent',
        'Student',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        // Super admins always have access
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Block users who only hold portal-only roles (Parent, Student)
        // Custom roles created by school admins pass through by default
        foreach (self::PORTAL_ONLY_ROLES as $blockedRole) {
            if ($user->hasRole($blockedRole)) {
                // If the user ONLY holds portal-only roles, block them
                $allRoles = $user->getRoleNames()->all();
                $nonPortalRoles = array_diff($allRoles, self::PORTAL_ONLY_ROLES);
                if (empty($nonPortalRoles)) {
                    abort(Response::HTTP_FORBIDDEN, 'You do not have permission to access the admin panel.');
                }
            }
        }

        return $next($request);
    }
}
