<x-layouts.base title="Two-Factor Verification — Codevexa SchoolOS">
    <div class="flex min-h-screen items-center justify-center bg-[var(--surface-bg)] p-4">
        <div class="school-card w-full max-w-md p-6 sm:p-8">
            <h1 class="text-lg font-bold text-[var(--text-primary)]">Two-Factor Authentication</h1>
            <p class="mt-1 text-xs text-[var(--text-muted)]">Enter the 6-digit code from your authenticator app or a recovery code.</p>

            <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-5 space-y-4">
                @csrf
                <x-ui.input label="Authentication or Recovery Code" name="code" type="text" required autofocus placeholder="123456 or XXXXX-XXXXX" />
                <x-ui.button type="submit" class="w-full">Verify &amp; Continue</x-ui.button>
            </form>
        </div>
    </div>
</x-layouts.base>

