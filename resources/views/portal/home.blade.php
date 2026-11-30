<x-layouts.portal title="Portal Home">
    <x-ui.card title="Welcome, {{ auth()->user()?->name }}" subtitle="Parent, Student & Teacher self-service portals will expand cleanly in Phase 7.">
        <p class="text-sm text-[var(--text-muted)]">
            Your tenant-scoped session is active for <strong>{{ $currentSchool?->name }}</strong>.
        </p>
    </x-ui.card>
</x-layouts.portal>

