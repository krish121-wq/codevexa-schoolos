<x-layouts.public title="Achievements & Toppers" metaDescription="Academic toppers, board exam results, and institutional awards at Green Valley Public School, Lucknow.">
    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Achievements & Academic Toppers</h1>
            <p class="mt-2 text-sm text-slate-200">Celebrating 100% Board Pass Rate, State Rank holders, and National Olympiad winners.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-12 sm:px-6">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($toppers as $idx => $topper)
                <div class="school-card school-card-hover flex items-center gap-4 p-6">
                    <img
                        src="{{ \App\Support\CmsMedia::url($topper->photo_path, 'images/demo/topper-' . (($idx % 6) + 1) . '.svg') }}"
                        alt="{{ $topper->student_name }}"
                        class="h-18 w-18 shrink-0 rounded-full object-cover"
                        loading="lazy"
                    >
                    <div>
                        <p class="text-2xl font-extrabold text-[var(--brand-primary)]">{{ number_format($topper->percentage, 1) }}%</p>
                        <h2 class="text-base font-bold text-[var(--text-primary)]">{{ $topper->student_name }}</h2>
                        <p class="text-xs text-[var(--text-muted)]">{{ $topper->class_name }} &bull; {{ $topper->academic_year }}</p>
                        @if ($topper->rank_label)
                            <x-ui.badge variant="success" class="mt-2">{{ $topper->rank_label }}</x-ui.badge>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="school-card p-6 sm:p-8">
            <h2 class="mb-6 text-xl font-extrabold text-[var(--text-primary)]">School Milestones & Recognitions</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['year' => '2026', 'title' => 'Best STEM Innovation Campus', 'org' => 'UP Education Excellence Awards'],
                    ['year' => '2025', 'title' => '100% Board Distinction', 'org' => 'CBSE Regional Merit Certificate'],
                    ['year' => '2024', 'title' => 'Green Campus Gold Rating', 'org' => 'National Eco-Schools Initiative'],
                    ['year' => '2023', 'title' => 'Inter-School Sports Champions', 'org' => 'Lucknow District Athletics'],
                ] as $award)
                    <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-4">
                        <span class="text-xs font-extrabold text-[var(--brand-primary)]">{{ $award['year'] }}</span>
                        <p class="mt-1 text-sm font-bold text-[var(--text-primary)]">{{ $award['title'] }}</p>
                        <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $award['org'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.public>

