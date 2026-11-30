<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Models\User;
use App\Services\AuditService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly Google2FA $google2fa,
        private readonly AuditService $audit,
    ) {}

    public function showSettings(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $pendingSecret = $request->session()->get('2fa_pending_secret');
        $qrSvg = null;

        if (! $user->hasTwoFactorEnabled()) {
            if (! is_string($pendingSecret) || $pendingSecret === '') {
                $pendingSecret = $this->google2fa->generateSecretKey();
                $request->session()->put('2fa_pending_secret', $pendingSecret);
            }

            $otpUrl = $this->google2fa->getQRCodeUrl(
                config('app.name', 'Codevexa SchoolOS'),
                $user->email ?? $user->name,
                $pendingSecret
            );

            $renderer = new ImageRenderer(new RendererStyle(180), new SvgImageBackEnd);
            $qrSvg = (new Writer($renderer))->writeString($otpUrl);
        }

        return view('auth.two-factor-settings', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'qrSvg' => $qrSvg,
            'recoveryCodes' => $request->session()->get('2fa_new_recovery_codes', []),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $secret = (string) $request->session()->get('2fa_pending_secret', '');

        if ($secret === '' || ! $this->google2fa->verifyKey($secret, (string) $request->input('code'))) {
            return back()->withErrors(['code' => __('Invalid authenticator code. Please try again.')]);
        }

        $plainRecovery = [];
        $hashedRecovery = [];
        for ($i = 0; $i < 8; $i++) {
            $code = Str::upper(Str::random(5).'-'.Str::random(5));
            $plainRecovery[] = $code;
            $hashedRecovery[] = Hash::make($code);
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $hashedRecovery,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('2fa_pending_secret');
        $request->session()->put('two_factor_verified', true);
        $request->session()->flash('2fa_new_recovery_codes', $plainRecovery);

        $this->audit->log('auth.2fa_enabled', $user, schoolId: $user->school_id);

        return back()->with('status', __('Two-factor authentication enabled successfully.'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget(['two_factor_verified', '2fa_pending_secret']);
        $this->audit->log('auth.2fa_disabled', $user, schoolId: $user->school_id);

        return back()->with('status', __('Two-factor authentication disabled.'));
    }

    public function showChallenge(): View
    {
        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(TwoFactorChallengeRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $input = trim((string) $request->input('code'));
        $secret = (string) $user->two_factor_secret;

        $verified = $secret !== '' && $this->google2fa->verifyKey($secret, $input);

        if (! $verified) {
            $codes = $user->two_factor_recovery_codes ?? [];
            foreach ($codes as $index => $hash) {
                if (Hash::check($input, $hash)) {
                    unset($codes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $verified = true;
                    break;
                }
            }
        }

        if (! $verified) {
            return back()->withErrors(['code' => __('The provided authentication code is invalid.')]);
        }

        $request->session()->regenerate();
        $request->session()->put('two_factor_verified', true);
        $this->audit->log('auth.2fa_verified', $user, schoolId: $user->school_id);

        return redirect()->intended($user->isSuperAdmin() ? route('super-admin.dashboard') : route('admin.dashboard'));
    }
}
