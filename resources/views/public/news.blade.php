<x-layouts.public title="Campus News" metaDescription="Latest school news, achievements, competitions, and announcements from Green Valley Public School, Lucknow.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Campus News & Highlights</h1>
            <p class="mt-2 text-sm text-slate-200">Stories of student achievement, workshops, and school milestones.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <form method="GET" action="{{ route('public.news') }}" class="mb-8 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('public.notices') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">View Official Circulars & Notices &rarr;</a>
            <div class="flex gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search news..." aria-label="Search news" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3.5 text-xs sm:w-64">
                <button type="submit" class="btn-brand rounded-xl px-4 py-2 text-xs font-bold">Search</button>
            </div>
        </form>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($newsItems as $item)
                <a href="{{ route('public.news.show', $item) }}" class="school-card school-card-hover flex flex-col justify-between p-6">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge variant="primary">Campus News</x-ui.badge>
                            <span class="text-xs text-[var(--text-muted)]">{{ $item->event_date->format('d M Y') }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-extrabold text-[var(--text-primary)]">{{ $item->title }}</h2>
                        <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-[var(--text-muted)]">{{ $item->description }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[var(--brand-primary)]">Read More &rarr;</span>
                </a>
            @endforeach
        </div>

        <div class="mt-8">{{ $newsItems->links() }}</div>
    </div>
</x-layouts.public>

