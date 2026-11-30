@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'btn-brand shadow-xs',
        'secondary' => 'bg-[var(--surface-card)] text-[var(--text-primary)] border border-[var(--surface-border)] hover:bg-[var(--surface-muted)]',
        'accent' => 'bg-amber-500 text-slate-950 hover:bg-amber-400 font-semibold',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'ghost' => 'text-[var(--text-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--text-primary)]',
        default => 'btn-brand',
    };

    $sizeClass = match ($size) {
        'sm' => 'min-h-[38px] px-3 py-1.5 text-xs rounded-lg',
        'lg' => 'min-h-[48px] px-5 py-3 text-sm rounded-xl',
        default => 'min-h-[44px] px-4 py-2 text-sm rounded-xl',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 font-medium cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed {$variantClass} {$sizeClass}"]) }}>
    {{ $slot }}
</button>

