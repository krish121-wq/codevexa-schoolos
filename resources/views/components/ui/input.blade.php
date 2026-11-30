@props([
    'label' => null,
    'name' => null,
    'error' => null,
    'hint' => null,
])

@php
    $resolvedError = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="block text-xs font-semibold tracking-wide text-[var(--text-primary)]">
            {{ $label }}
        </label>
    @endif

    <input
        @if ($name) id="{{ $name }}" name="{{ $name }}" @endif
        {{ $attributes->merge([
            'class' => 'min-h-[44px] w-full rounded-xl border bg-[var(--surface-card)] px-3.5 py-2 text-sm text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--brand-primary)]/40 '.($resolvedError ? 'border-red-500' : 'border-[var(--surface-border)] focus:border-[var(--brand-primary)]'),
        ]) }}
    />

    @if ($resolvedError)
        <p class="text-xs font-medium text-red-600 dark:text-red-400">{{ $resolvedError }}</p>
    @elseif ($hint)
        <p class="text-xs text-[var(--text-muted)]">{{ $hint }}</p>
    @endif
</div>

