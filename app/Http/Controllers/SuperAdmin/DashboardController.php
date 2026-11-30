<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $schoolsCount = School::query()->count();
        $activeSchoolsCount = School::query()->where('status', SchoolStatus::Active)->count();
        $suspendedSchoolsCount = School::query()->where('status', SchoolStatus::Suspended)->count();
        $totalUsersCount = User::query()->where('is_super_admin', false)->count();
        $plansCount = Plan::query()->where('is_active', true)->count();

        $recentSchools = School::query()
            ->with('plan')
            ->latest()
            ->take(6)
            ->get();

        $recentAudits = AuditLog::query()
            ->with(['actor:id,name', 'school:id,name'])
            ->latest('created_at')
            ->take(10)
            ->get();

        return view('super-admin.dashboard', [
            'schoolsCount' => $schoolsCount,
            'activeSchoolsCount' => $activeSchoolsCount,
            'suspendedSchoolsCount' => $suspendedSchoolsCount,
            'totalUsersCount' => $totalUsersCount,
            'plansCount' => $plansCount,
            'recentSchools' => $recentSchools,
            'recentAudits' => $recentAudits,
        ]);
    }
}
