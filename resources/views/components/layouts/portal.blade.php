@props(['title' => 'Portal'])

@php
    $school = $currentSchool ?? app(\App\Support\TenantContext::class)->school();
    $user = auth()->user();
@endphp

<x-layouts.base :title="$title . ' — ' . ($school?->name ?? 'Codevexa SchoolOS')">
    <header class="sticky top-0 z-30 border-b border-[var(--surface-border)] bg-[var(--surface-card)]/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4">
            <a href="{{ route('portal.home') }}" class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl text-sm font-bold text-white" style="background: var(--brand-primary);">
                    {{ $school?->initials() ?? 'CS' }}
                </div>
                <div>
                    <span class="block text-sm font-bold text-[var(--text-primary)]">{{ $school?->name ?? 'School Portal' }}</span>
                    <span class="block text-[11px] text-[var(--text-muted)]">{{ $user?->name }}</span>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] px-3 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                        {{ __('Sign Out') }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl p-4 sm:p-6">
        {{ $slot }}
    </main>
</x-layouts.base>

