<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ImpersonateSchoolRequest;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ImpersonationController extends Controller
{
    public function __construct(
        private readonly SchoolProvisioner $provisioner,
    ) {}

    public function store(ImpersonateSchoolRequest $request, School $school): RedirectResponse
    {
        Gate::authorize('impersonate', $school);

        /** @var User $superAdmin */
        $superAdmin = $request->user();
        $this->provisioner->impersonate($superAdmin, $school, (string) $request->validated('reason'));

        return redirect()->route('admin.dashboard')
            ->with('status', __('Impersonating :school. All actions are audited.', ['school' => $school->name]));
    }

    public function destroy(): RedirectResponse
    {
        $returned = $this->provisioner->stopImpersonation();

        if ($returned === null) {
            return redirect()->route('login');
        }

        return redirect()->route('super-admin.dashboard')
            ->with('status', __('Returned to Super Admin console.'));
    }
}
