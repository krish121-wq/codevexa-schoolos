<x-layouts.public title="News & Official Notices" metaDescription="Search and browse official school circulars, urgent announcements, and campus news at Green Valley Public School.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">News & Official Notices</h1>
            <p class="mt-2 text-sm text-slate-200">Circulars, announcements, academic updates & campus news.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        {{-- Search & Filter Bar --}}
        <form method="GET" action="{{ route('public.notices') }}" class="mb-8 flex flex-col gap-3 rounded-2xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-2">
                @foreach (['all' => 'All Updates', 'notices' => 'Notices', 'news' => 'Campus News', 'urgent' => 'Urgent'] as $k => $label)
                    <a href="{{ route('public.notices', array_filter(['filter' => $k === 'all' ? null : $k, 'q' => $search ?: null])) }}" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $filter === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-bg)] text-[var(--text-primary)] hover:bg-[var(--surface-muted)]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="flex gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search notices or news..." aria-label="Search notices or news" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-xs sm:w-64">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <button type="submit" class="btn-brand rounded-xl px-4 py-2 text-xs font-bold">Search</button>
            </div>
        </form>

        {{-- Campus News Section --}}
        @if ($newsItems->isNotEmpty())
            <div class="mb-12">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-xl font-extrabold text-[var(--text-primary)]">Campus News</h2>
                    <a href="{{ route('public.news') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">Dedicated News Feed &rarr;</a>
                </div>
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($newsItems as $item)
                        <a href="{{ route('public.news.show', $item) }}" class="school-card school-card-hover flex flex-col justify-between p-5">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <x-ui.badge variant="primary">News</x-ui.badge>
                                    <span class="text-[11px] font-medium text-[var(--text-muted)]">{{ $item->event_date->format('d M Y') }}</span>
                                </div>
                                <h3 class="mt-3 text-base font-bold text-[var(--text-primary)]">{{ $item->title }}</h3>
                                <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-[var(--text-muted)]">{{ $item->description }}</p>
                            </div>
                            <span class="mt-4 text-xs font-bold text-[var(--brand-primary)]">Read Full Story &rarr;</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Official Notices List --}}
        @if ($notices instanceof \Illuminate\Pagination\AbstractPaginator ? $notices->isNotEmpty() : $notices->isNotEmpty())
            <div>
                <h2 class="mb-4 text-xl font-extrabold text-[var(--text-primary)]">Official Circulars & Notices</h2>
                <div class="space-y-4">
                    @foreach ($notices as $notice)
                        <a href="{{ route('public.notices.show', $notice) }}" class="school-card school-card-hover block p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-[var(--text-primary)]">{{ $notice->title }}</h3>
                                <div class="flex items-center gap-2">
                                    @if ($notice->is_emergency)
                                        <x-ui.badge variant="danger">Urgent</x-ui.badge>
                                    @endif
                                    <span class="text-xs text-[var(--text-muted)]">{{ $notice->published_at?->format('d M Y') }}</span>
                                </div>
                            </div>
                            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-[var(--text-muted)]">{{ $notice->body }}</p>
                            <span class="mt-3 inline-block text-xs font-bold text-[var(--brand-primary)]">Read Circular &rarr;</span>
                        </a>
                    @endforeach
                </div>
                @if ($notices instanceof \Illuminate\Pagination\AbstractPaginator)
                    <div class="mt-8">{{ $notices->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.public>
