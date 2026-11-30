@props(['title' => null, 'metaDescription' => null, 'structuredData' => null])

@php
    $school = $currentSchool ?? app(\App\Support\TenantContext::class)->school();
    $schoolName = $school?->name ?? 'Green Valley Public School';
    $schoolPhone = $school?->phone ?: '+91 98110 01100';
    $schoolEmail = $school?->email ?: 'office@greenvalley.edu.in';
    $whatsappDigits = preg_replace('/\D+/', '', $schoolPhone) ?: '919811001100';
    $locationParts = array_filter([
        $school?->city ?: 'Lucknow',
        $school?->state ?: 'Uttar Pradesh',
    ]);
    $cityState = implode(', ', $locationParts);
    $fullAddress = trim(($school?->address ?: 'Sector 14, Gomti Nagar Extension') . ', ' . $cityState . ($school?->pincode ? ' - ' . $school->pincode : ''));

    $defaultStructuredData = $structuredData ?? [
        '@context' => 'https://schema.org',
        '@type' => 'School',
        'name' => $schoolName,
        'description' => $metaDescription ?: ($school?->tagline ?: 'Shaping Curious Minds Since 1998'),
        'url' => url('/'),
        'telephone' => $schoolPhone,
        'email' => $schoolEmail,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $school?->address ?: 'Sector 14, Gomti Nagar Extension',
            'addressLocality' => $school?->city ?: 'Lucknow',
            'addressRegion' => $school?->state ?: 'Uttar Pradesh',
            'postalCode' => $school?->pincode ?: '226010',
            'addressCountry' => 'IN',
        ],
    ];
@endphp

<x-layouts.base
    :title="($title ? $title . ' — ' : '') . $schoolName"
    :metaDescription="$metaDescription"
    :structuredData="$defaultStructuredData"
>
    {{-- Slim Top Bar --}}
    <div class="border-b border-white/10 bg-[var(--brand-primary-dark)] text-xs text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6">
            <div class="flex flex-wrap items-center gap-4">
                <a href="tel:{{ preg_replace('/\s+/', '', $schoolPhone) }}" class="inline-flex items-center gap-1.5 hover:text-amber-300 transition-colors">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2 3.5A1.5 1.5 0 013.5 2h2.7a1 1 0 01.98.804l.65 3.248a1 1 0 01-.29.93l-1.45 1.45a16.03 16.03 0 006.928 6.928l1.45-1.45a1 1 0 01.93-.29l3.248.65a1 1 0 01.804.98v2.7A1.5 1.5 0 0119.5 21C10.94 21 3 13.06 3 4.5z"/></svg>
                    <span>{{ $schoolPhone }}</span>
                </a>
                <a href="mailto:{{ $schoolEmail }}" class="hidden sm:inline-flex items-center gap-1.5 hover:text-amber-300 transition-colors">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>{{ $schoolEmail }}</span>
                </a>
                <span class="hidden md:inline-flex items-center gap-1.5 text-white/85">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11a3 3 0 100-6 3 3 0 000 6z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    <span>{{ $cityState }}</span>
                </span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('public.results') }}" class="hidden sm:inline font-medium hover:text-amber-300 transition-colors">Results</a>
                <span class="hidden sm:inline text-white/30">|</span>
                <a href="{{ route('public.pay') }}" class="hidden sm:inline font-medium hover:text-amber-300 transition-colors">Pay Fees</a>
                <span class="hidden sm:inline text-white/30">|</span>
                <div class="flex items-center gap-2.5" aria-label="Social Media Links">
                    <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="hover:text-amber-300 transition-colors">
                        <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24"><path d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.3l.7-3H13v-1.5c0-.28.22-.5.5-.5z"/></svg>
                    </a>
                    <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="hover:text-amber-300 transition-colors">
                        <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 01-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 017.8 2zm-.2 2A3.6 3.6 0 004 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 003.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 110 2.5 1.25 1.25 0 010-2.5zM12 7a5 5 0 110 10 5 5 0 010-10zm0 2a3 3 0 100 6 3 3 0 000-6z"/></svg>
                    </a>
                    <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="hover:text-amber-300 transition-colors">
                        <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24"><path d="M21.58 7.19a2.5 2.5 0 00-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42a2.5 2.5 0 00-1.76 1.77C2 8.76 2 12 2 12s0 3.24.42 4.81a2.5 2.5 0 001.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 001.76-1.77C22 15.24 22 12 22 12s0-3.24-.42-4.81zM10 15V9l5.2 3L10 15z"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Sticky Main Header --}}
    <header x-data="{ navOpen: false, aboutOpen: false, academicsOpen: false }" class="sticky top-0 z-40 border-b border-[var(--surface-border)] bg-[var(--surface-card)]/95 shadow-xs backdrop-blur-md">
        <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
            {{-- Logo --}}
            <a href="{{ route('public.home') }}" class="flex min-w-0 items-center gap-3">
                @if ($school?->logo_path)
                    <img src="{{ \App\Support\CmsMedia::url($school->logo_path) }}" alt="{{ $schoolName }} Logo" class="h-11 w-11 shrink-0 rounded-xl object-cover">
                @else
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold text-white shadow-sm" style="background: linear-gradient(135deg, var(--brand-primary), var(--brand-ink));">
                        {{ $school?->initials() ?? 'GV' }}
                    </div>
                @endif
                <div class="min-w-0">
                    <span class="block truncate text-sm font-extrabold tracking-tight text-[var(--text-primary)] sm:text-base">{{ $schoolName }}</span>
                    <span class="hidden truncate text-[11px] font-medium text-[var(--text-muted)] sm:block">{{ $school?->tagline ?? 'Shaping Curious Minds Since 1998' }}</span>
                </div>
            </a>

            {{-- Desktop Navigation --}}
            <nav aria-label="Main Navigation" class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('public.home') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.home') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    Home
                </a>

                {{-- About Dropdown --}}
                <div class="relative" x-on:mouseenter="aboutOpen = true" x-on:mouseleave="aboutOpen = false">
                    <button type="button" x-on:click="aboutOpen = !aboutOpen" :aria-expanded="aboutOpen.toString()" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.about', 'public.staff', 'public.achievements', 'public.testimonials') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                        <span>About</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="aboutOpen" x-cloak x-transition class="absolute left-0 top-full z-50 w-52 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-1.5 shadow-xl">
                        <a href="{{ route('public.about') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">About Our School</a>
                        <a href="{{ route('public.about') }}#principal" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Principal's Message</a>
                        <a href="{{ route('public.staff') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Staff & Faculty</a>
                        <a href="{{ route('public.achievements') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Achievements & Toppers</a>
                        <a href="{{ route('public.testimonials') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Testimonials</a>
                    </div>
                </div>

                {{-- Academics Dropdown --}}
                <div class="relative" x-on:mouseenter="academicsOpen = true" x-on:mouseleave="academicsOpen = false">
                    <button type="button" x-on:click="academicsOpen = !academicsOpen" :aria-expanded="academicsOpen.toString()" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.academics', 'public.results', 'public.pay') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                        <span>Academics</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="academicsOpen" x-cloak x-transition class="absolute left-0 top-full z-50 w-52 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-1.5 shadow-xl">
                        <a href="{{ route('public.academics') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Curriculum & Classes</a>
                        <a href="{{ route('public.results') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Exam Results</a>
                        <a href="{{ route('public.pay') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Fee Structure & Payment</a>
                        <a href="{{ route('public.events') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]">Events & Calendar</a>
                    </div>
                </div>

                <a href="{{ route('public.admissions') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.admissions', 'public.apply') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    Admissions
                </a>
                <a href="{{ route('public.facilities') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.facilities') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    Facilities
                </a>
                <a href="{{ route('public.gallery') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.gallery') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    Gallery
                </a>
                <a href="{{ route('public.notices') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.notices*') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    News
                </a>
                <a href="{{ route('public.contact') }}" class="rounded-lg px-3 py-2 text-xs font-semibold transition-colors {{ request()->routeIs('public.contact') ? 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]' : 'text-[var(--text-primary)] hover:bg-[var(--surface-muted)] hover:text-[var(--brand-primary)]' }}">
                    Contact
                </a>
            </nav>

            {{-- Header Actions --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('public.apply') }}" class="hidden sm:inline-flex items-center rounded-xl bg-[var(--brand-accent)] px-4 py-2 text-xs font-extrabold text-slate-950 shadow-xs transition hover:brightness-95">
                    Apply Now
                </a>
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('super-admin.dashboard') : (auth()->user()->hasAnyRole(['Parent', 'Student']) ? route('portal.home') : route('admin.dashboard')) }}" class="btn-brand rounded-xl px-3.5 py-2 text-xs font-semibold">
                        Console
                    </a>
                @else
                    <a href="{{ route('portal.login') }}" class="btn-brand hidden sm:inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold">
                        Parent Login
                    </a>
                @endauth
                <button type="button" x-on:click="navOpen = !navOpen" :aria-expanded="navOpen.toString()" aria-label="Toggle navigation menu" class="flex h-10 w-10 items-center justify-center rounded-xl border border-[var(--surface-border)] text-[var(--text-primary)] hover:bg-[var(--surface-muted)] lg:hidden">
                    <svg x-show="!navOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="navOpen" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div x-show="navOpen" x-cloak x-transition class="border-t border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-4 lg:hidden">
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('public.home') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Home</a>
                <a href="{{ route('public.about') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">About Us</a>
                <a href="{{ route('public.academics') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Academics</a>
                <a href="{{ route('public.admissions') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Admissions</a>
                <a href="{{ route('public.facilities') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Facilities</a>
                <a href="{{ route('public.staff') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Staff & Faculty</a>
                <a href="{{ route('public.achievements') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Toppers & Awards</a>
                <a href="{{ route('public.gallery') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Gallery</a>
                <a href="{{ route('public.events') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Events</a>
                <a href="{{ route('public.notices') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">News & Notices</a>
                <a href="{{ route('public.testimonials') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Testimonials</a>
                <a href="{{ route('public.contact') }}" class="rounded-lg px-3 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Contact Us</a>
                <a href="{{ route('public.results') }}" class="rounded-lg bg-[var(--surface-muted)] px-3 py-2.5 text-xs font-semibold text-[var(--brand-primary)]">Check Results</a>
                <a href="{{ route('public.pay') }}" class="rounded-lg bg-[var(--surface-muted)] px-3 py-2.5 text-xs font-semibold text-[var(--brand-primary)]">Pay Fees</a>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 border-t border-[var(--surface-border)] pt-3">
                <a href="{{ route('public.apply') }}" class="rounded-xl bg-[var(--brand-accent)] px-3 py-2.5 text-center text-xs font-extrabold text-slate-950">Apply Now</a>
                <a href="{{ route('portal.login') }}" class="btn-brand rounded-xl px-3 py-2.5 text-center text-xs font-semibold">Parent Login</a>
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    {{-- 4-Column Footer --}}
    <footer class="mt-20 border-t border-[var(--surface-border)] bg-[var(--brand-ink)] text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            {{-- Col 1: About --}}
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold text-white" style="background: var(--brand-primary);">
                        {{ $school?->initials() ?? 'GV' }}
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-white">{{ $schoolName }}</p>
                        <p class="text-[11px] text-slate-400">CBSE Affiliated K-12 Campus</p>
                    </div>
                </div>
                <p class="mt-4 text-xs leading-relaxed text-slate-300">
                    Nurturing curious minds since 1998 with NEP-aligned academics, modern STEM labs, compassionate educators, and seamless parent communication.
                </p>
                <div class="mt-5 flex items-center gap-3">
                    <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-[var(--brand-primary)] transition-colors">
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24"><path d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.3l.7-3H13v-1.5c0-.28.22-.5.5-.5z"/></svg>
                    </a>
                    <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-[var(--brand-primary)] transition-colors">
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 01-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 017.8 2zm-.2 2A3.6 3.6 0 004 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 003.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 110 2.5 1.25 1.25 0 010-2.5zM12 7a5 5 0 110 10 5 5 0 010-10zm0 2a3 3 0 100 6 3 3 0 000-6z"/></svg>
                    </a>
                    <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white hover:bg-[var(--brand-primary)] transition-colors">
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 24 24"><path d="M21.58 7.19a2.5 2.5 0 00-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42a2.5 2.5 0 00-1.76 1.77C2 8.76 2 12 2 12s0 3.24.42 4.81a2.5 2.5 0 001.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 001.76-1.77C22 15.24 22 12 22 12s0-3.24-.42-4.81zM10 15V9l5.2 3L10 15z"/></svg>
                    </a>
                </div>
            </div>

            {{-- Col 2: Quick Links --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">Quick Links</h3>
                <ul class="mt-4 space-y-2.5 text-xs">
                    <li><a href="{{ route('public.about') }}" class="hover:text-amber-300 transition-colors">About Us</a></li>
                    <li><a href="{{ route('public.academics') }}" class="hover:text-amber-300 transition-colors">Academics & Curriculum</a></li>
                    <li><a href="{{ route('public.facilities') }}" class="hover:text-amber-300 transition-colors">Campus Facilities</a></li>
                    <li><a href="{{ route('public.staff') }}" class="hover:text-amber-300 transition-colors">Staff & Faculty</a></li>
                    <li><a href="{{ route('public.achievements') }}" class="hover:text-amber-300 transition-colors">Achievements & Toppers</a></li>
                    <li><a href="{{ route('public.gallery') }}" class="hover:text-amber-300 transition-colors">Photo Gallery</a></li>
                    <li><a href="{{ route('public.testimonials') }}" class="hover:text-amber-300 transition-colors">Parent Testimonials</a></li>
                </ul>
            </div>

            {{-- Col 3: Admissions & Contact --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">Admissions & Contact</h3>
                <ul class="mt-4 space-y-2.5 text-xs">
                    <li><a href="{{ route('public.admissions') }}" class="hover:text-amber-300 transition-colors">Admissions Process</a></li>
                    <li><a href="{{ route('public.apply') }}" class="hover:text-amber-300 transition-colors">Apply Online (2026-27)</a></li>
                    <li><a href="{{ route('public.pay') }}" class="hover:text-amber-300 transition-colors">Pay School Fees</a></li>
                    <li><a href="{{ route('public.results') }}" class="hover:text-amber-300 transition-colors">Check Exam Results</a></li>
                    <li><a href="{{ route('public.notices') }}" class="hover:text-amber-300 transition-colors">News & Circulars</a></li>
                    <li><a href="{{ route('public.events') }}" class="hover:text-amber-300 transition-colors">Events & Calendar</a></li>
                    <li><a href="{{ route('public.contact') }}" class="hover:text-amber-300 transition-colors">Contact School Office</a></li>
                </ul>
                <div class="mt-4 space-y-1 text-xs text-slate-400">
                    <p>{{ $fullAddress }}</p>
                    <p>Phone: {{ $schoolPhone }}</p>
                    <p>Email: {{ $schoolEmail }}</p>
                </div>
            </div>

            {{-- Col 4: Working Hours & Legal --}}
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">Working Hours</h3>
                <ul class="mt-4 space-y-2 text-xs text-slate-300">
                    <li class="flex justify-between gap-2"><span>Mon &ndash; Fri</span><span class="font-semibold text-white">8:00 AM &ndash; 2:30 PM</span></li>
                    <li class="flex justify-between gap-2"><span>Saturday</span><span class="font-semibold text-white">8:00 AM &ndash; 12:30 PM</span></li>
                    <li class="flex justify-between gap-2"><span>Office Desk</span><span class="font-semibold text-white">8:00 AM &ndash; 3:30 PM</span></li>
                    <li class="flex justify-between gap-2"><span>Sunday</span><span class="text-amber-300">Closed</span></li>
                </ul>
                <h3 class="mt-6 text-xs font-extrabold uppercase tracking-wider text-white">Policies</h3>
                <ul class="mt-3 space-y-2 text-xs">
                    <li><a href="{{ route('public.privacy') }}" class="hover:text-amber-300 transition-colors">Privacy Policy</a></li>
                    <li><a href="{{ route('public.terms') }}" class="hover:text-amber-300 transition-colors">Terms & Conditions</a></li>
                    <li><a href="{{ route('public.sitemap') }}" class="hover:text-amber-300 transition-colors">XML Sitemap</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10 bg-black/20">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-5 text-xs text-slate-400 sm:flex-row sm:px-6">
                <p>&copy; {{ now()->year }} {{ $schoolName }}, {{ $cityState }}. All rights reserved.</p>
                <p>Powered by <strong class="text-white">Codevexa SchoolOS</strong></p>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Chat Button --}}
    <a
        href="https://wa.me/{{ $whatsappDigits }}?text={{ urlencode('Hello ' . $schoolName . ', I would like to know more about admissions.') }}"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Chat on WhatsApp with {{ $schoolName }}"
        class="fixed bottom-5 right-5 z-50 flex items-center gap-2 rounded-full bg-emerald-600 px-4 py-3 text-xs font-bold text-white shadow-lg transition hover:scale-105 hover:bg-emerald-500"
    >
        <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.79 14.11c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.83-.11-.42-.13-.96-.31-1.65-.61-2.9-1.26-4.79-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.77-.36.19 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.82 2 .89 2.15.07.15.12.32.02.52-.1.2-.15.32-.29.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.3.76 1.26 1.64 2.04 1.13 1.01 2.08 1.32 2.38 1.47.3.15.47.12.64-.08.17-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.08.13.08.73-.16 1.41z"/></svg>
        <span class="hidden sm:inline">WhatsApp Us</span>
    </a>
</x-layouts.base>
