@props(['title' => 'Admin Panel'])

@php
    $school = $currentSchool ?? app(\App\Support\TenantContext::class)->school();
    $user = auth()->user();
    $menuGroups = [
        [
            'heading' => 'Overview',
            'items' => [
                ['label' => __('Dashboard'), 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'home', 'show' => true],
            ],
        ],
        [
            'heading' => 'School Operations',
            'items' => [
                ['label' => __('Admissions'), 'route' => 'admin.admissions', 'active' => 'admin.admissions', 'icon' => 'inbox', 'show' => $user?->can('admissions.view') && $school?->hasModule('admissions')],
                ['label' => __('Students'), 'route' => 'admin.students', 'active' => 'admin.students', 'icon' => 'users', 'show' => $user?->can('students.view') && $school?->hasModule('students')],
                ['label' => __('Academics'), 'route' => 'admin.academics', 'active' => 'admin.academics', 'icon' => 'book', 'show' => $user?->can('academics.view')],
                ['label' => __('Attendance'), 'route' => 'admin.attendance', 'active' => 'admin.attendance', 'icon' => 'check', 'show' => $user?->can('attendance.view') && $school?->hasModule('attendance')],
                ['label' => __('Fees'), 'route' => 'admin.fees', 'active' => 'admin.fees', 'icon' => 'credit', 'show' => $user?->can('fees.view') && $school?->hasModule('fees')],
                ['label' => __('Exams'), 'route' => 'admin.exams', 'active' => 'admin.exams', 'icon' => 'award', 'show' => $user?->can('exams.view') && $school?->hasModule('exams')],
            ],
        ],
        [
            'heading' => 'Automation & Growth',
            'items' => [
                ['label' => __('Communication'), 'route' => 'admin.communication', 'active' => 'admin.communication', 'icon' => 'megaphone', 'show' => ($user?->can('notices.view') || $user?->can('whatsapp.manage'))],
                ['label' => __('Reports'), 'route' => 'admin.reports', 'params' => [], 'active' => 'admin.reports', 'icon' => 'chart', 'show' => $user?->can('reports.view') && $school?->hasModule('reports')],
                ['label' => __('Campus Services'), 'route' => 'admin.extras', 'params' => [], 'active' => 'admin.extras', 'icon' => 'building', 'show' => true],
                ['label' => __('Website CMS'), 'route' => 'admin.cms', 'active' => 'admin.cms', 'icon' => 'globe', 'show' => $user?->can('cms.manage') && $school?->hasModule('website')],
            ],
        ],
        [
            'heading' => 'Administration',
            'items' => [
                ['label' => __('Settings'), 'route' => 'admin.settings', 'active' => 'admin.settings', 'icon' => 'cog', 'show' => $user?->can('settings.manage') || $user?->can('roles.manage')],
            ],
        ],
    ];
@endphp

<x-layouts.base :title="$title . ' — ' . ($school?->name ?? 'Codevexa SchoolOS')">
    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen">
        <!-- Mobile Overlay -->
        <div x-show="sidebarOpen" x-transition.opacity x-on:click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden" x-cloak></div>

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-68 flex-col border-r border-[var(--surface-border)] bg-[var(--surface-card)] transition-transform duration-200 lg:static lg:z-auto"
        >
            <div class="flex h-16 items-center justify-between border-b border-[var(--surface-border)] px-5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    @if ($school?->logo_path)
                        <img src="{{ \App\Support\CmsMedia::url($school->logo_path) }}" alt="{{ $school->name }}" class="h-9 w-9 rounded-xl object-cover">
                    @else
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl text-sm font-bold text-white" style="background: var(--brand-primary);">
                            {{ $school?->initials() ?? 'CS' }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[var(--text-primary)]">{{ $school?->name ?? 'SchoolOS' }}</p>
                        <p class="truncate text-[11px] text-[var(--text-muted)]">Session {{ $school?->academic_year_label ?? '2026-27' }}</p>
                    </div>
                </a>
                <button type="button" x-on:click="sidebarOpen = false" class="rounded-lg p-1.5 text-[var(--text-muted)] lg:hidden">&times;</button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                @foreach ($menuGroups as $group)
                    @php $visibleItems = collect($group['items'])->filter(fn ($i) => $i['show']); @endphp
                    @if ($visibleItems->isNotEmpty())
                        <div>
                            <p class="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-[var(--text-muted)]">{{ $group['heading'] }}</p>
                            <div class="space-y-1">
                                @foreach ($visibleItems as $item)
                                    @php
                                        $isActive = request()->routeIs($item['active']) || request()->is('admin/module/'.$item['active']);
                                        $href = route($item['route'], $item['params'] ?? []);
                                    @endphp
                                    <a
                                        href="{{ $href }}"
                                        class="flex min-h-[42px] items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors {{ $isActive ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)] font-semibold' : 'text-[var(--text-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--text-primary)]' }}"
                                    >
                                        <span class="h-2 w-2 rounded-full {{ $isActive ? 'bg-[var(--brand-primary)]' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-[var(--surface-border)] p-4">
                <a href="{{ route('public.home') }}" target="_blank" class="flex items-center justify-between rounded-xl bg-[var(--surface-muted)] px-3.5 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:opacity-90">
                    <span>View Public Website</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Bar -->
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-[var(--surface-border)] bg-[var(--surface-card)] px-4 shadow-2xs sm:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" x-on:click="sidebarOpen = true" class="flex h-10 w-10 items-center justify-center rounded-xl border border-[var(--surface-border)] text-[var(--text-primary)] lg:hidden" aria-label="Open menu">
                        &#9776;
                    </button>
                    <div class="hidden sm:block">
                        <input
                            type="search"
                            placeholder="Global search: students, parents, receipts, applications..."
                            class="h-10 w-72 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-xs text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:border-[var(--brand-primary)] focus:outline-none md:w-96"
                        >
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <form method="POST" action="{{ route('locale.switch') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ app()->getLocale() === 'en' ? 'hi' : 'en' }}">
                        <button type="submit" class="min-h-[38px] rounded-xl border border-[var(--surface-border)] px-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)] cursor-pointer">
                            {{ app()->getLocale() === 'en' ? 'EN / हिं' : 'हिं / EN' }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('theme.toggle') }}">
                        @csrf
                        <button type="submit" class="min-h-[38px] rounded-xl border border-[var(--surface-border)] px-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)] cursor-pointer" title="Toggle theme">
                            {{ $user?->dark_mode ? 'Light' : 'Dark' }}
                        </button>
                    </form>

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = !open" class="flex min-h-[40px] items-center gap-2.5 rounded-xl border border-[var(--surface-border)] px-3 py-1.5 text-left hover:bg-[var(--surface-muted)] cursor-pointer">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold text-white" style="background: var(--brand-primary);">
                                {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                            </span>
                            <span class="hidden text-xs sm:block">
                                <span class="block font-semibold text-[var(--text-primary)]">{{ $user?->name }}</span>
                                <span class="block text-[10px] text-[var(--text-muted)]">{{ $user?->getRoleNames()->first() ?? 'Staff' }}</span>
                            </span>
                        </button>

                        <div x-show="open" x-on:click.outside="open = false" x-cloak class="school-card absolute right-0 mt-2 w-52 p-2 shadow-xl">
                            <a href="{{ route('two-factor.settings') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">
                                2FA &amp; Security
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 cursor-pointer">
                                    {{ __('Sign Out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-5 sm:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
