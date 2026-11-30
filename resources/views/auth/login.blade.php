<x-layouts.base title="Sign In — {{ $school?->name ?? 'Codevexa SchoolOS' }}">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6" style="background: radial-gradient(circle at 15% 15%, rgba(11, 124, 143, 0.12) 0%, transparent 45%), radial-gradient(circle at 85% 85%, rgba(245, 165, 36, 0.10) 0%, transparent 45%), var(--surface-bg);">
        <div class="w-full max-w-5xl space-y-6">
            {{-- Top Back Link --}}
            <div class="flex items-center justify-between">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[var(--brand-primary)] hover:underline">
                    <span aria-hidden="true">&larr;</span> Back to {{ $school?->name ?? 'School Website' }}
                </a>
                <a href="{{ route('portal.login') }}" class="text-xs font-semibold text-[var(--text-muted)] hover:text-[var(--brand-primary)]">
                    Parent OTP Login &rarr;
                </a>
            </div>

            {{-- Main Split Auth Card --}}
            <div class="overflow-hidden rounded-2xl border border-[var(--surface-border)] bg-[var(--surface-card)] shadow-xl lg:grid lg:grid-cols-12">
                {{-- Left Branded School Panel --}}
                <div class="relative flex flex-col justify-between overflow-hidden p-8 text-white lg:col-span-5" style="background: linear-gradient(155deg, var(--brand-ink) 0%, #092544 55%, var(--brand-primary-dark) 100%);">
                    <img
                        src="{{ \App\Support\CmsMedia::url(null, 'images/demo/hero-campus.jpg') }}"
                        alt=""
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-15 mix-blend-luminosity"
                    >
                    <div class="relative z-10">
                        <div class="flex items-center gap-3">
                            @if ($school?->logo_path)
                                <img src="{{ \App\Support\CmsMedia::url($school->logo_path) }}" alt="{{ $school->name }}" class="h-11 w-11 rounded-xl object-cover ring-2 ring-white/20">
                            @else
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-base font-extrabold text-white ring-1 ring-white/25 backdrop-blur-xs">
                                    {{ $school?->initials() ?? 'GV' }}
                                </div>
                            @endif
                            <div>
                                <p class="text-sm font-extrabold tracking-tight">{{ $school?->name ?? 'Green Valley Public School' }}</p>
                                <p class="text-[11px] text-slate-300">{{ $school?->city ? $school->city . ', ' . $school->state : 'CBSE Affiliated K-12 Campus' }}</p>
                            </div>
                        </div>

                        <h1 class="font-display mt-8 text-2xl font-bold leading-snug sm:text-3xl">
                            School Automation &amp; Academic Console
                        </h1>
                        <p class="mt-3 text-xs leading-relaxed text-slate-200">
                            Unified workspace for Principals, Teachers, Accountants, Receptionists, Parents, and Students.
                        </p>
                    </div>

                    <div class="relative z-10 mt-8 space-y-2.5 border-t border-white/15 pt-5 text-xs text-slate-200">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500/20 text-[10px] font-bold text-emerald-300">&#10003;</span>
                            <span>Role-based access &amp; encrypted records</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500/20 text-[10px] font-bold text-emerald-300">&#10003;</span>
                            <span>Instant WhatsApp attendance &amp; fee sync</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500/20 text-[10px] font-bold text-emerald-300">&#10003;</span>
                            <span>Powered by <strong class="text-white">Codevexa SchoolOS</strong></span>
                        </div>
                    </div>
                </div>

                {{-- Right Sign-In Form --}}
                <div class="p-6 sm:p-10 lg:col-span-7" x-data="{ email: @js(old('email', '')), password: '', showPass: false, selectedRole: '' }" x-on:fill-demo.window="email = $event.detail.email; password = $event.detail.password; selectedRole = $event.detail.role">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Secure Sign In</span>
                        <h2 class="font-display mt-1 text-2xl font-bold text-[var(--text-primary)]">Sign in to your account</h2>
                        <p class="mt-1 text-xs text-[var(--text-muted)]">Enter your school email and password to access your dashboard.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="login-email" class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Email Address</label>
                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                x-model="email"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="principal@greenvalley.edu.in"
                                class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-sm text-[var(--text-primary)] transition focus:border-[var(--brand-primary)] focus:bg-[var(--surface-card)] focus:outline-none"
                            >
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between">
                                <label for="login-password" class="block text-xs font-semibold text-[var(--text-primary)]">Password</label>
                            </div>
                            <div class="relative">
                                <input
                                    id="login-password"
                                    name="password"
                                    :type="showPass ? 'text' : 'password'"
                                    x-model="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] pl-3.5 pr-16 text-sm text-[var(--text-primary)] transition focus:border-[var(--brand-primary)] focus:bg-[var(--surface-card)] focus:outline-none"
                                >
                                <button
                                    type="button"
                                    x-on:click="showPass = !showPass"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-[11px] font-bold text-[var(--text-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--text-primary)]"
                                    x-text="showPass ? 'Hide' : 'Show'"
                                >
                                    Show
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-[var(--text-muted)]">
                                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-[var(--surface-border)] text-[var(--brand-primary)]">
                                <span>Keep me signed in</span>
                            </label>
                            <a href="{{ route('portal.login') }}" class="font-semibold text-[var(--brand-primary)] hover:underline">
                                Use Parent OTP instead
                            </a>
                        </div>

                        <button type="submit" class="btn-brand flex min-h-[46px] w-full cursor-pointer items-center justify-center rounded-xl px-5 text-sm font-bold shadow-sm">
                            {{ __('Sign In to Console') }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Demo Mode Quick Credentials (only shown when APP_DEMO_MODE=true) --}}
            @if ($demoMode)
                <div class="school-card p-6" x-data="{ activeEmail: '' }">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-[var(--text-primary)]">Quick Demo Access</h2>
                            <p class="text-xs text-[var(--text-muted)]">Click any role below to auto-fill credentials and test its dashboard.</p>
                        </div>
                        <x-ui.badge variant="warning">Demo Mode Active</x-ui.badge>
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                        @php
                            $demoAccounts = [
                                ['role' => 'Principal / Admin', 'email' => 'principal@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Full School'],
                                ['role' => 'Teacher', 'email' => 'teacher@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Academics'],
                                ['role' => 'Accountant', 'email' => 'accountant@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Fees'],
                                ['role' => 'Receptionist', 'email' => 'reception@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Admissions'],
                                ['role' => 'Parent Portal', 'email' => 'parent@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Family'],
                                ['role' => 'Student Portal', 'email' => 'student@greenvalley.edu.in', 'pass' => 'Demo@1234', 'tag' => 'Learner'],
                                ['role' => 'Super Admin', 'email' => 'superadmin@codevexa.in', 'pass' => 'Codevexa@2026', 'tag' => 'Platform'],
                            ];
                        @endphp

                        @foreach ($demoAccounts as $acc)
                            <button
                                type="button"
                                x-on:click="activeEmail = '{{ $acc['email'] }}'; $dispatch('fill-demo', { email: '{{ $acc['email'] }}', password: '{{ $acc['pass'] }}', role: '{{ $acc['role'] }}' })"
                                :class="activeEmail === '{{ $acc['email'] }}' ? 'border-[var(--brand-primary)] bg-[var(--brand-primary-soft)] ring-1 ring-[var(--brand-primary)]' : 'border-[var(--surface-border)] bg-[var(--surface-bg)] hover:border-[var(--brand-primary)]'"
                                class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left transition"
                            >
                                <div class="min-w-0">
                                    <span class="block truncate text-xs font-bold text-[var(--text-primary)]">{{ $acc['role'] }}</span>
                                    <span class="block truncate text-[11px] text-[var(--text-muted)]">{{ $acc['email'] }}</span>
                                </div>
                                <span class="shrink-0 rounded-lg bg-[var(--surface-card)] px-2 py-1 text-[10px] font-bold text-[var(--brand-primary)] shadow-2xs">{{ $acc['tag'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.base>
