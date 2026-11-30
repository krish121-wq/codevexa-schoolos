<x-layouts.public title="Parent & Alumni Testimonials" metaDescription="Read what parents and alumni say about Green Valley Public School, Lucknow.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Parent & Alumni Testimonials</h1>
            <p class="mt-2 text-sm text-slate-200">Trusted by over 1,200 families across Lucknow, Uttar Pradesh.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($testimonials as $item)
                <div class="school-card flex flex-col justify-between p-6">
                    <div>
                        <div class="mb-3 flex gap-1 text-amber-500" aria-label="{{ $item->rating ?? 5 }} out of 5 stars">
                            @for ($s = 0; $s < ($item->rating ?? 5); $s++)
                                <span>&#9733;</span>
                            @endfor
                        </div>
                        <p class="text-sm italic leading-relaxed text-[var(--text-muted)]">&ldquo;{{ $item->content }}&rdquo;</p>
                    </div>
                    <div class="mt-6 border-t border-[var(--surface-border)] pt-4">
                        <p class="text-sm font-bold text-[var(--text-primary)]">{{ $item->author_name }}</p>
                        <p class="text-xs text-[var(--text-muted)]">{{ $item->author_role }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.public>

