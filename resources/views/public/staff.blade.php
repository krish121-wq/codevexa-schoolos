<x-layouts.public title="Staff & Faculty" metaDescription="Meet our experienced principal, department heads, and dedicated faculty at Green Valley Public School, Lucknow.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Leadership & Faculty</h1>
            <p class="mt-2 text-sm text-slate-200">Passionate educators mentoring every learner with care and academic rigour.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($staff as $idx => $member)
                <div class="school-card school-card-hover flex flex-col p-6">
                    <img
                        src="{{ \App\Support\CmsMedia::url($member->photo_path, 'images/demo/staff-' . (($idx % 8) + 1) . '.svg') }}"
                        alt="{{ $member->name }}"
                        class="h-24 w-24 rounded-2xl object-cover shadow-xs"
                        loading="lazy"
                    >
                    <h2 class="mt-4 text-base font-extrabold text-[var(--text-primary)]">{{ $member->name }}</h2>
                    <p class="text-xs font-bold text-[var(--brand-primary)]">{{ $member->designation }}</p>
                    @if ($member->qualification)
                        <p class="mt-1 text-[11px] font-medium text-[var(--text-muted)]">{{ $member->qualification }}</p>
                    @endif
                    @if ($member->bio)
                        <p class="mt-3 text-xs leading-relaxed text-[var(--text-muted)]">{{ $member->bio }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.public>

