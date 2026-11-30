@props([
    'title' => config('app.name', 'Codevexa SchoolOS'),
    'metaDescription' => null,
    'structuredData' => null,
])

@php
    $isDark = (bool) (auth()->user()?->dark_mode ?? session('dark_mode', false));
    $cssVars = $brandCssVariables ?? app(\App\Support\TenantContext::class)->cssVariables();
    $styleString = collect($cssVars)->map(fn ($v, $k) => "{$k}: {$v};")->implode(' ');
    $resolvedDescription = $metaDescription ?: 'Green Valley Public School — CBSE Affiliated K-12 Campus in Lucknow, Uttar Pradesh. Admissions, Academics, Results, Fee Payment & Parent Portal.';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $isDark ? 'dark' : '' }}" style="{{ $styleString }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $cssVars['--brand-primary'] ?? '#0B7C8F' }}">
    <meta name="description" content="{{ $resolvedDescription }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $resolvedDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @if ($structuredData)
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</head>
<body class="min-h-screen antialiased">
    @if (session('impersonator_id'))
        <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-500 px-4 py-2 text-xs font-semibold text-slate-950">
            <span>
                Impersonating <strong>{{ $currentSchool?->name ?? 'School' }}</strong> as {{ auth()->user()?->name }}
                (Super Admin: {{ session('impersonator_name') }}) &mdash; Reason: {{ session('impersonation_reason') }}
            </span>
            <form method="POST" action="{{ route('super-admin.impersonate.stop') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg bg-slate-950 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Exit Impersonation
                </button>
            </form>
        </div>
    @elseif (config('schoolos.demo_mode'))
        <div class="flex flex-wrap items-center justify-between gap-2 bg-[var(--brand-ink)] px-4 py-1.5 text-xs text-slate-100">
            <span class="flex items-center gap-2">
                <span class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>
                <strong>{{ __('Demo Mode') }}:</strong> Codevexa SchoolOS sandbox active (WhatsApp Log Driver &amp; Demo Credentials Enabled).
            </span>
            <div class="flex items-center gap-3">
                <a href="{{ route('public.home') }}" class="underline hover:text-amber-300">Public Website</a>
                @auth
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('super-admin.dashboard') }}" class="underline hover:text-amber-300">Super Admin</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="underline hover:text-amber-300">{{ __('Sign In') }}</a>
                @endauth
            </div>
        </div>
    @endif

    {{ $slot }}

    <x-ui.toast />
    @livewireScripts
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        }
    </script>
    @stack('scripts')
</body>
</html>
