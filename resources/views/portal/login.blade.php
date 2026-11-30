<x-layouts.public title="Parent WhatsApp OTP Login">
    <div class="mx-auto max-w-md px-4 py-14 sm:px-6">
        <x-ui.card title="Parent Portal Login" subtitle="{{ $school?->name ?? 'SchoolOS' }} &bull; Passwordless WhatsApp OTP">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-500/10 p-3.5 text-xs font-semibold text-emerald-700">{{ session('status') }}</div>
            @endif

            @php $otpPhone = session('otp_phone', old('phone', '')); @endphp

            @if (! session('otp_phone'))
                <form method="POST" action="{{ route('portal.otp.send') }}" class="space-y-4">
                    @csrf
                    <x-ui.input label="Registered Parent WhatsApp Number" name="phone" :value="$otpPhone" required placeholder="+9198XXXXXXXX" />
                    <x-ui.button type="submit" size="lg" class="w-full">Send 6-Digit WhatsApp OTP</x-ui.button>
                </form>
            @else
                <form method="POST" action="{{ route('portal.otp.verify') }}" class="space-y-4">
                    @csrf
                    <x-ui.input label="Mobile Number" name="phone" :value="$otpPhone" required readonly />
                    <x-ui.input label="Enter 6-Digit OTP" name="otp" inputmode="numeric" maxlength="6" required autofocus placeholder="123456" />
                    <x-ui.button type="submit" size="lg" class="w-full">Verify &amp; Enter Portal</x-ui.button>
                </form>
                <p class="mt-3 text-center text-xs text-[var(--text-muted)]">
                    <a href="{{ route('portal.login') }}" class="underline">Try a different number</a>
                </p>
            @endif

            @if (config('schoolos.demo_mode'))
                <div class="mt-5 rounded-xl border border-amber-400/30 bg-amber-500/10 p-3 text-xs">
                    <strong>Demo Tip:</strong> Use parent phone <code>+919811001105</code> — generated OTP appears in Admin &rarr; Communication &rarr; Phone Chat Preview, or login with email at <a href="{{ route('login') }}" class="underline font-semibold">/login</a>.
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.public>

