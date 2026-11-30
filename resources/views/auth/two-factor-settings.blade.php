@php
    $layout = $user->isSuperAdmin() ? 'layouts.super-admin' : 'layouts.admin';
@endphp

<x-dynamic-component :component="$layout" title="2FA & Security">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card title="Two-Factor Authentication (TOTP)" subtitle="Protect privileged Super Admin and School Admin accounts with authenticator codes.">
            @if ($user->hasTwoFactorEnabled())
                <div class="mb-4 flex items-center gap-2">
                    <x-ui.badge variant="success">2FA Enabled</x-ui.badge>
                    <span class="text-xs text-[var(--text-muted)]">Enabled on {{ $user->two_factor_confirmed_at?->format('d M Y, H:i') }}</span>
                </div>

                @if (! empty($recoveryCodes))
                    <div class="mb-5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4">
                        <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Save these one-time recovery codes safely:</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 font-mono text-xs text-[var(--text-primary)]">
                            @foreach ($recoveryCodes as $code)
                                <div class="rounded bg-[var(--surface-card)] px-2.5 py-1">{{ $code }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-4 border-t border-[var(--surface-border)] pt-4">
                    @csrf
                    @method('DELETE')
                    <x-ui.input label="Confirm Current Password to Disable 2FA" name="current_password" type="password" required />
                    <x-ui.button type="submit" variant="danger">Disable Two-Factor Authentication</x-ui.button>
                </form>
            @else
                <div class="grid gap-6 sm:grid-cols-2 items-center">
                    <div class="flex flex-col items-center rounded-xl border border-[var(--surface-border)] bg-white p-4">
                        {!! $qrSvg !!}
                        <p class="mt-2 text-center font-mono text-xs text-slate-600">{{ $pendingSecret }}</p>
                    </div>
                    <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
                        @csrf
                        <p class="text-xs text-[var(--text-muted)]">Scan the QR code in Google Authenticator / Authy and enter the 6-digit code to activate.</p>
                        <x-ui.input label="6-Digit Verification Code" name="code" type="text" maxlength="6" required placeholder="000000" />
                        <x-ui.button type="submit" class="w-full">Enable 2FA</x-ui.button>
                    </form>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-dynamic-component>

