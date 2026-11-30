<x-layouts.public :title="$item->title">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <a href="{{ route('public.news') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[var(--brand-primary)] hover:underline">
            &larr; Back to Campus News
        </a>

        <div class="mt-6 grid gap-8 lg:grid-cols-12">
            <article class="school-card p-6 sm:p-8 lg:col-span-8">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="primary">Campus News</x-ui.badge>
                    <span class="text-xs text-[var(--text-muted)]">{{ $item->event_date->format('d M Y') }}</span>
                    @if ($item->venue)
                        <span class="text-xs text-[var(--text-muted)]">&bull; {{ $item->venue }}</span>
                    @endif
                </div>
                <h1 class="mt-4 text-2xl font-extrabold text-[var(--text-primary)] sm:text-3xl">{{ $item->title }}</h1>
                <div class="mt-6 space-y-4 text-sm leading-relaxed text-[var(--text-muted)]">
                    {!! nl2br(e($item->description)) !!}
                </div>
            </article>

            <aside class="space-y-4 lg:col-span-4">
                <div class="school-card p-5">
                    <h2 class="text-sm font-extrabold text-[var(--text-primary)]">More Campus News</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($recent as $r)
                            <a href="{{ route('public.news.show', $r) }}" class="block rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3 hover:border-[var(--brand-primary)]">
                                <p class="text-xs font-bold text-[var(--text-primary)]">{{ $r->title }}</p>
                                <p class="mt-1 text-[11px] text-[var(--text-muted)]">{{ $r->event_date->format('d M Y') }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.public>

