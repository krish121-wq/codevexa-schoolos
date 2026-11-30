<x-layouts.public title="Page Not Found">
    <div class="mx-auto max-w-3xl px-4 py-20 text-center sm:px-6">
        <div class="school-card p-10">
            <span class="inline-flex rounded-full bg-[var(--brand-primary-soft)] px-4 py-1.5 text-xs font-extrabold text-[var(--brand-primary)]">Error 404</span>
            <h1 class="mt-4 text-3xl font-extrabold text-[var(--text-primary)] sm:text-4xl">Page Not Found</h1>
            <p class="mt-3 text-sm text-[var(--text-muted)]">The page you are looking for may have moved or no longer exists. Use the quick links below to continue exploring.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('public.home') }}" class="btn-brand rounded-xl px-5 py-3 text-xs font-bold">Return to Home</a>
                <a href="{{ route('public.admissions') }}" class="rounded-xl border border-[var(--surface-border)] px-5 py-3 text-xs font-bold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Admissions</a>
                <a href="{{ route('public.contact') }}" class="rounded-xl border border-[var(--surface-border)] px-5 py-3 text-xs font-bold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Contact Us</a>
            </div>
        </div>
    </div>
</x-layouts.public>

