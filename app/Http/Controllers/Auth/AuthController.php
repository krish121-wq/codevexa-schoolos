<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SystemRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TenantContext $tenant,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login', [
            'demoMode' => (bool) config('schoolos.demo_mode'),
            'school' => $this->tenant->school(),
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = Str::lower((string) $request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Too many login attempts. Try again in :seconds seconds.', ['seconds' => $seconds])]);
        }

        $credentials = $request->only('email', 'password');
        $user = User::query()->where('email', $credentials['email'])->first();

        // Enforce tenant boundary when logging in on a school-specific host.
        $currentSchool = $this->tenant->school();
        if ($user !== null && ! $user->isSuperAdmin() && $currentSchool !== null && $user->school_id !== $currentSchool->id) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('These credentials do not match our records.')]);
        }

        if ($user !== null && ! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Your account has been deactivated. Contact school administration.')]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log(
                event: 'auth.login_failed',
                metadata: ['email' => $credentials['email']],
                schoolId: $currentSchool?->id
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('These credentials do not match our records.')]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        $request->session()->forget('two_factor_verified');

        /** @var User $authenticated */
        $authenticated = Auth::user();
        $authenticated->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        if ($authenticated->school_id !== null) {
            $authenticated->loadMissing('school');
            $this->tenant->setSchool($authenticated->school);
            if ($authenticated->school !== null) {
                $request->session()->put('tenant_slug', $authenticated->school->slug);
            }
        }

        $this->audit->log(
            event: 'auth.login',
            auditable: $authenticated,
            schoolId: $authenticated->school_id
        );

        if ($authenticated->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        return redirect()->intended($this->redirectTarget($authenticated));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $this->audit->log(
                event: 'auth.logout',
                auditable: $user,
                schoolId: $user->school_id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function switchLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:en,hi'],
        ]);

        $request->session()->put('locale', $validated['locale']);
        if ($request->user() !== null) {
            $request->user()->update(['locale' => $validated['locale']]);
        }

        return back();
    }

    public function toggleDarkMode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $current = $user !== null ? (bool) $user->dark_mode : (bool) $request->session()->get('dark_mode', false);
        $next = ! $current;
        $request->session()->put('dark_mode', $next);
        if ($user !== null) {
            $user->update(['dark_mode' => $next]);
        }

        return back();
    }

    private function redirectTarget(User $user): string
    {
        if ($user->isSuperAdmin()) {
            return route('super-admin.dashboard');
        }

        if ($user->school_id !== null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->school_id);
        }

        if ($user->hasAnyRole([SystemRole::Parent->value, SystemRole::Student->value])) {
            return route('portal.home');
        }

        return route('admin.dashboard');
    }
}
