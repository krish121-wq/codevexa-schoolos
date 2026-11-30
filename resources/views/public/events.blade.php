<x-layouts.public title="Events & Calendar" metaDescription="Upcoming academic events, cultural celebrations, PTMs, and sports days at Green Valley Public School.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Events & Academic Calendar</h1>
            <p class="mt-2 text-sm text-slate-200">Stay updated with school celebrations, exhibitions, parent-teacher meetings & sports meets.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="mb-8 flex flex-wrap gap-2">
            @foreach (['all' => 'All Events', 'academic' => 'Academic', 'cultural' => 'Cultural', 'sports' => 'Sports', 'meeting' => 'Meetings'] as $k => $label)
                <a href="{{ route('public.events', $k === 'all' ? [] : ['type' => $k]) }}" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeType === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)] hover:bg-[var(--surface-muted)]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($events as $event)
                <div class="school-card school-card-hover p-5">
                    <div class="flex items-start gap-4">
                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl text-white" style="background: var(--brand-primary);">
                            <span class="text-lg font-extrabold leading-none">{{ $event->event_date->format('d') }}</span>
                            <span class="text-[10px] font-bold uppercase">{{ $event->event_date->format('M Y') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-ui.badge variant="primary">{{ ucfirst($event->type) }}</x-ui.badge>
                            <h2 class="mt-2 text-base font-bold text-[var(--text-primary)]">{{ $event->title }}</h2>
                            @if ($event->venue)
                                <p class="mt-0.5 text-xs font-medium text-[var(--brand-primary)]">{{ $event->venue }}</p>
                            @endif
                            @if ($event->description)
                                <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">{{ $event->description }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">{{ $events->links() }}</div>
    </div>
</x-layouts.public>
