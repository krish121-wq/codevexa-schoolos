@props([
    'label',
    'value',
    'hint' => null,
    'trend' => null,
    'variant' => 'primary',
])

@php
    $accentMap = [
        'primary' => 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]',
        'accent' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        'danger' => 'bg-red-500/10 text-red-600 dark:text-red-400',
    ];
    $iconClass = $accentMap[$variant] ?? $accentMap['primary'];
@endphp

<div {{ $attributes->merge(['class' => 'school-card p-5 transition-transform duration-150 hover:-translate-y-0.5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-[var(--text-muted)]">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-[var(--text-primary)]">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $hint }}</p>
            @endif
        </div>
        @isset($icon)
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $iconClass }}">
                {{ $icon }}
            </div>
        @endisset
    </div>
    @if ($trend)
        <div class="mt-3 flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
            {{ $trend }}
        </div>
    @endif
</div>

