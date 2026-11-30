<x-layouts.public :title="$notice->title">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <a href="{{ route('public.notices') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[var(--brand-primary)] hover:underline">
            &larr; Back to All Notices
        </a>

        <div class="mt-6 grid gap-8 lg:grid-cols-12">
            <article class="school-card p-6 sm:p-8 lg:col-span-8">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($notice->is_emergency)
                        <x-ui.badge variant="danger">Urgent Notice</x-ui.badge>
                    @else
                        <x-ui.badge variant="primary">Official Circular</x-ui.badge>
                    @endif
                    <span class="text-xs text-[var(--text-muted)]">Published {{ $notice->published_at?->format('d M Y, h:i A') }}</span>
                </div>
                <h1 class="mt-4 text-2xl font-extrabold text-[var(--text-primary)] sm:text-3xl">{{ $notice->title }}</h1>
                <div class="mt-6 space-y-4 text-sm leading-relaxed text-[var(--text-muted)]">
                    {!! nl2br(e($notice->body)) !!}
                </div>
            </article>

            <aside class="space-y-4 lg:col-span-4">
                <div class="school-card p-5">
                    <h2 class="text-sm font-extrabold text-[var(--text-primary)]">Recent Circulars</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($recent as $item)
                            <a href="{{ route('public.notices.show', $item) }}" class="block rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3 hover:border-[var(--brand-primary)]">
                                <p class="text-xs font-bold text-[var(--text-primary)]">{{ $item->title }}</p>
                                <p class="mt-1 text-[11px] text-[var(--text-muted)]">{{ $item->published_at?->format('d M Y') }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.public>

