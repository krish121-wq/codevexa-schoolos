@props(['title' => 'Super Admin Console'])

<x-layouts.base :title="$title . ' — Codevexa SchoolOS'">
    <div class="min-h-screen bg-[var(--surface-bg)]">
        <header class="border-b border-[var(--surface-border)] bg-[var(--brand-ink)] text-white">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-6">
                    <a href="{{ route('super-admin.dashboard') }}" class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400 text-sm font-extrabold text-slate-950">CV</span>
                        <div>
                            <span class="block text-sm font-bold tracking-tight">Codevexa SchoolOS</span>
                            <span class="block text-[10px] uppercase tracking-widest text-teal-300">Platform Super Admin</span>
                        </div>
                    </a>

                    <nav class="hidden items-center gap-1 md:flex">
                        <a href="{{ route('super-admin.dashboard') }}" class="rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('super-admin.dashboard') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10' }}">Overview</a>
                        <a href="{{ route('super-admin.schools') }}" class="rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('super-admin.schools') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10' }}">Schools</a>
                        <a href="{{ route('super-admin.plans') }}" class="rounded-lg px-3 py-2 text-xs font-semibold {{ request()->routeIs('super-admin.plans') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10' }}">Plans &amp; Limits</a>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('two-factor.settings') }}" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium text-white hover:bg-white/20">2FA</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-red-500/20 px-3 py-1.5 text-xs font-semibold text-red-200 hover:bg-red-500/30 cursor-pointer">{{ __('Sign Out') }}</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
