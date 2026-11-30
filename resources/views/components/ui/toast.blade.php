<div
    x-data="{
        toasts: [],
        add(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:schoolos-toast.window="add($event.detail.message, $event.detail.type ?? 'success')"
    x-on:notify.window="add($event.detail.message ?? $event.detail[0]?.message ?? 'Saved', $event.detail.type ?? $event.detail[0]?.type ?? 'success')"
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2"
    aria-live="polite"
>
    @if (session('status'))
        <div x-init="add(@js(session('status')), 'success')"></div>
    @endif
    @if (session('warning'))
        <div x-init="add(@js(session('warning')), 'warning')"></div>
    @endif
    @if (session('error'))
        <div x-init="add(@js(session('error')), 'danger')"></div>
    @endif

    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition
            class="pointer-events-auto flex items-start gap-3 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-4 shadow-lg"
        >
            <span
                class="mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full"
                :class="{
                    'bg-emerald-500': toast.type === 'success',
                    'bg-amber-500': toast.type === 'warning',
                    'bg-red-500': toast.type === 'danger'
                }"
            ></span>
            <p class="flex-1 text-sm font-medium text-[var(--text-primary)]" x-text="toast.message"></p>
            <button type="button" x-on:click="remove(toast.id)" class="text-xs text-[var(--text-muted)] hover:text-[var(--text-primary)]">&times;</button>
        </div>
    </template>
</div>

