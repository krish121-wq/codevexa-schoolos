<?php

namespace App\Http\Controllers\Portal;

use App\Enums\SystemRole;
use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\PortalOtpSession;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BlindIndexService;
use App\Services\WhatsAppService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

class PortalOtpController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly BlindIndexService $blind,
        private readonly WhatsAppService $whatsapp,
        private readonly AuditService $audit,
    ) {}

    public function showLogin(): View
    {
        return view('portal.login', [
            'school' => $this->tenant->school(),
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $normalized = $this->blind->normalizePhone($validated['phone']);
        $phoneHash = $this->blind->hash($normalized);

        if ($normalized !== null && $phoneHash !== null) {
            $guardian = Guardian::query()
                ->where('phone_hash', $phoneHash)
                ->first();

            if ($guardian !== null) {
                $otp = (string) random_int(100000, 999999);

                PortalOtpSession::query()->create([
                    'school_id' => $school->id,
                    'phone_hash' => $phoneHash,
                    'otp_hash' => Hash::make($otp),
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(10),
                ]);

                $this->whatsapp->queueEvent(
                    school: $school,
                    eventKey: 'parent_otp',
                    toPhone: $normalized,
                    recipientName: $guardian->name,
                    variables: [$otp, $school->name],
                    forceSync: true,
                    bypassRuleCheck: true,
                );
            }
        }

        return redirect()->route('portal.login')
            ->with('otp_phone', $validated['phone'])
            ->with('status', __('If this mobile number is registered with a parent account, a 6-digit WhatsApp OTP has been sent.'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'otp' => ['required', 'digits:6'],
        ]);

        $normalized = $this->blind->normalizePhone($validated['phone']);
        $phoneHash = $this->blind->hash($normalized);

        if ($normalized === null || $phoneHash === null) {
            return back()->withErrors(['otp' => __('Invalid or expired OTP.')]);
        }

        /** @var PortalOtpSession|null $session */
        $session = PortalOtpSession::query()
            ->where('phone_hash', $phoneHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($session === null || $session->attempts >= 5 || ! Hash::check($validated['otp'], $session->otp_hash)) {
            if ($session !== null) {
                $session->increment('attempts');
            }

            return back()->with('otp_phone', $validated['phone'])->withErrors(['otp' => __('Invalid or expired OTP.')]);
        }

        $session->update(['used_at' => now()]);

        $guardians = Guardian::query()->where('phone_hash', $phoneHash)->get();
        if ($guardians->isEmpty()) {
            return back()->withErrors(['otp' => __('No linked student profile found.')]);
        }

        /** @var Guardian $primaryGuardian */
        $primaryGuardian = $guardians->first();
        $user = $primaryGuardian->user_id !== null
            ? User::query()->where('id', $primaryGuardian->user_id)->where('school_id', $school->id)->first()
            : User::query()->where('school_id', $school->id)->where('phone_hash', $phoneHash)->first();

        if ($user === null) {
            /** @var User $user */
            $user = User::query()->create([
                'school_id' => $school->id,
                'name' => $primaryGuardian->name ?: 'Parent User',
                'email' => 'parent.'.substr($phoneHash, 0, 10).'@'.$school->slug.'.local',
                'password' => Hash::make(Str::random(32)),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->setPhone($normalized);
            $user->save();

            app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);
            $user->assignRole(SystemRole::Parent->value);
        }

        Guardian::query()->where('phone_hash', $phoneHash)->update(['user_id' => $user->id]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('two_factor_verified', true);
        $request->session()->put('tenant_slug', $school->slug);

        $this->audit->log('auth.portal_otp_login', $user, schoolId: $school->id);

        return redirect()->route('portal.home');
    }
}
