@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
    x-on:close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div x-show="open" x-transition.opacity x-on:click="open = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

    <div
        x-show="open"
        x-transition
        class="school-card relative z-10 w-full {{ $maxWidth }} p-6 shadow-2xl"
    >
        <div class="mb-4 flex items-center justify-between gap-4">
            <h3 class="text-base font-semibold text-[var(--text-primary)]">{{ $title }}</h3>
            <button type="button" x-on:click="open = false" class="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--surface-muted)]">
                &times;
            </button>
        </div>
        {{ $slot }}
    </div>
</div>

