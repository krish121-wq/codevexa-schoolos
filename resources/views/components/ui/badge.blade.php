@props(['variant' => 'neutral'])

@php
    $classes = match ($variant) {
        'primary' => 'bg-[var(--brand-primary-soft)] text-[var(--brand-primary)] border-[var(--brand-primary)]/20',
        'success' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20',
        'warning' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/20',
        'danger' => 'bg-red-500/10 text-red-700 dark:text-red-300 border-red-500/20',
        default => 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-500/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>

