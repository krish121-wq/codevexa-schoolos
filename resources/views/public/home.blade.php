<x-layouts.public title="Home" metaDescription="Green Valley Public School, Lucknow — CBSE Affiliated K-12 Campus. Admissions Open 2026-27, Academic Excellence, Smart Classrooms & Parent Portal.">
    @php
        $hero = $banners->first();
        $heroImage = \App\Support\CmsMedia::url($hero?->image_path, 'images/demo/hero-campus.jpg');
        $faqs = [
            ['q' => 'What is the admission age criteria for Nursery & Class 1?', 'a' => 'As per NEP 2020 guidelines, children must be 3+ years for Nursery and 6+ years for Class 1 as of 31st March of the academic year.'],
            ['q' => 'Which documents do I need for admission?', 'a' => 'Birth certificate, previous report card, transfer certificate (for Class 2 and above), Aadhaar of the child and two photographs.'],
            ['q' => 'Can I pay the school fee in instalments?', 'a' => 'Yes, tuition fees can be paid monthly or quarterly via UPI, Cards, or NetBanking with instant WhatsApp & PDF receipts.'],
            ['q' => 'Is school transport available across Lucknow?', 'a' => 'Yes, we operate 22+ GPS-tracked buses across Gomti Nagar, Indira Nagar, Hazratganj, and nearby routes with trained female attendants.'],
            ['q' => 'How are attendance and exam results shared?', 'a' => 'Daily attendance alerts, notices, and published exam report cards are delivered automatically via WhatsApp and the Parent OTP Portal.'],
        ];
    @endphp

    {{-- Hero Section (Editorial + Live Application Tracker Card) --}}
    <section class="relative overflow-hidden pb-24 pt-12 sm:pb-28 sm:pt-16" style="background: radial-gradient(circle at 82% 20%, rgba(245, 165, 36, 0.16) 0%, transparent 45%), linear-gradient(135deg, var(--brand-ink) 0%, #092544 55%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-12">
            <div class="text-white lg:col-span-7">
                <span class="inline-flex items-center gap-2 rounded-full border border-amber-300/30 bg-amber-400/15 px-3.5 py-1 text-xs font-semibold text-amber-300">
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    Admissions open for {{ $school?->academic_year_label ?? '2026–27' }}, Nursery to Class 12
                </span>

                <h1 class="font-display mt-5 text-3xl font-bold leading-[1.12] tracking-tight sm:text-5xl lg:text-[54px]">
                    {{ $hero?->title ?: 'A school where every child is known by name' }}
                </h1>

                <p class="mt-4 max-w-xl text-sm leading-relaxed text-slate-200 sm:text-base">
                    {{ $hero?->subtitle ?: 'Small classes, caring teachers, and a campus built around curiosity. Apply online, track your application, and hear from us on WhatsApp the same day.' }}
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ $hero?->cta_url ?: route('public.apply') }}" class="rounded-xl bg-[var(--brand-accent)] px-6 py-3.5 text-sm font-extrabold text-slate-950 shadow-md transition hover:brightness-95">
                        {{ $hero?->cta_text ?: 'Apply online' }}
                    </a>
                    <a href="{{ route('public.contact') }}" class="rounded-xl border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/20">
                        Book a campus visit
                    </a>
                </div>

                {{-- Trust Stats Strip --}}
                <div class="mt-9 grid grid-cols-2 gap-6 border-t border-white/15 pt-6 sm:grid-cols-4">
                    @foreach ([
                        ['value' => '28+', 'label' => 'years of teaching'],
                        ['value' => '1,250+', 'label' => 'students enrolled'],
                        ['value' => '99.4%', 'label' => 'board pass rate'],
                        ['value' => '18:1', 'label' => 'teacher ratio'],
                    ] as $badge)
                        <div>
                            <p class="font-display text-2xl font-bold text-white">{{ $badge['value'] }}</p>
                            <p class="mt-0.5 text-xs text-slate-300">{{ $badge['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right Column: Campus Preview + Live Application Tracker Card --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-white/15 bg-white p-6 text-[var(--text-primary)] shadow-2xl">
                    <div class="flex items-center justify-between gap-3 border-b border-[var(--surface-border)] pb-4">
                        <div>
                            <h2 class="font-display text-lg font-bold text-[var(--text-primary)]">Track your application</h2>
                            <p class="text-xs text-[var(--text-muted)]">Application GVS-0147 &bull; Aarav Sharma &bull; Class 5</p>
                        </div>
                        <img src="{{ $heroImage }}" alt="{{ $school?->name ?? 'Green Valley Public School' }} Campus" class="h-12 w-16 rounded-lg object-cover border border-[var(--surface-border)]" width="64" height="48">
                    </div>
                    <ol class="mt-4 space-y-3.5">
                        @foreach ([
                            ['num' => '✓', 'bg' => 'bg-emerald-600 text-white', 'title' => 'Form received', 'sub' => 'Confirmed on WhatsApp in under a minute'],
                            ['num' => '✓', 'bg' => 'bg-emerald-600 text-white', 'title' => 'Documents verified', 'sub' => 'Birth certificate and previous report card'],
                            ['num' => '3', 'bg' => 'bg-[var(--brand-accent)] text-slate-950', 'title' => 'Interaction with the principal', 'sub' => 'Saturday, 6 December, 10:30 AM'],
                            ['num' => '4', 'bg' => 'bg-[var(--surface-muted)] text-[var(--text-muted)]', 'title' => 'Admission decision', 'sub' => 'You will get a message within 2 working days'],
                        ] as $track)
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-extrabold {{ $track['bg'] }}">{{ $track['num'] }}</span>
                                <div>
                                    <p class="text-xs font-bold text-[var(--text-primary)]">{{ $track['title'] }}</p>
                                    <p class="text-[11px] text-[var(--text-muted)]">{{ $track['sub'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- 4 Quick-Link Cards (Cleanly positioned above fold, zero clipping) --}}
    <section class="relative z-10 mx-auto -mt-12 max-w-7xl px-4 sm:px-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['title' => 'Online Admission', 'desc' => 'Fill the form, upload documents and get your application number instantly.', 'route' => 'public.apply', 'cta' => 'Apply now', 'icon' => 'M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
                ['title' => 'Pay School Fees', 'desc' => 'See pending dues and pay by UPI or card. Receipt arrives on WhatsApp.', 'route' => 'public.pay', 'cta' => 'Pay online', 'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
                ['title' => 'Attendance & Portal', 'desc' => 'Daily absence alerts, homework updates and leave requests in one place.', 'route' => 'portal.login', 'cta' => 'Open parent portal', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['title' => 'Check Results', 'desc' => 'Enter roll number and date of birth to view and download the report card.', 'route' => 'public.results', 'cta' => 'Check result', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ] as $tile)
                <a href="{{ route($tile['route']) }}" class="school-card school-card-hover group flex flex-col justify-between p-6">
                    <div>
                        <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tile['icon'] }}"/>
                            </svg>
                        </div>
                        <h2 class="text-base font-bold text-[var(--text-primary)] group-hover:text-[var(--brand-primary)]">{{ $tile['title'] }}</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">{{ $tile['desc'] }}</p>
                    </div>
                    <span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[var(--brand-primary)]">
                        {{ $tile['cta'] }} <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Since 1998 Editorial Story + Principal Quote + 4 Metric Columns --}}
    <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
        <div class="grid items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="overflow-hidden rounded-2xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-2 shadow-sm">
                    <img src="{{ $heroImage }}" alt="{{ $school?->name ?? 'Green Valley Public School' }} Building" class="h-auto w-full rounded-xl object-cover" loading="lazy" width="800" height="560">
                </div>
            </div>
            <div class="lg:col-span-7">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Our Legacy</span>
                <h2 class="font-display mt-2 text-2xl font-bold text-[var(--text-primary)] sm:text-4xl">
                    Since 1998, a school that grows with the family
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-[var(--text-muted)]">
                    Green Valley began with 80 students and one building in Lucknow, Uttar Pradesh. Today it is a thriving CBSE-affiliated K-12 campus where siblings learn together, teachers know every family, and curiosity leads every classroom.
                </p>

                <blockquote class="mt-5 rounded-2xl bg-[var(--brand-ink)] p-5 text-white">
                    <p class="text-xs italic leading-relaxed text-slate-200 sm:text-sm">
                        &ldquo;We do not measure a school by its walls, but by how safe, curious, and confident a child feels walking through the gates each morning.&rdquo;
                    </p>
                    <footer class="mt-3 text-xs font-bold text-amber-300">Dr. Meera Sharma, Principal</footer>
                </blockquote>

                <div class="mt-7 grid grid-cols-2 gap-6 sm:grid-cols-4">
                    @foreach ([
                        ['num' => '28', 'label' => 'years of teaching'],
                        ['num' => '74', 'label' => 'qualified teachers'],
                        ['num' => '12', 'label' => 'acres of campus'],
                        ['num' => '40+', 'label' => 'clubs and activities'],
                    ] as $m)
                        <div class="border-l-2 border-[var(--brand-primary)] pl-3.5">
                            <p class="font-display text-2xl font-bold text-[var(--text-primary)]">{{ $m['num'] }}</p>
                            <p class="mt-0.5 text-xs text-[var(--text-muted)]">{{ $m['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Academics Wing Cards --}}
    <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h2 class="font-display text-2xl font-bold text-[var(--text-primary)] sm:text-4xl">Academics from Nursery to Class 12</h2>
                <p class="mt-2 max-w-2xl text-sm text-[var(--text-muted)]">A clear path for each stage, with NEP 2020 learning that moves from play to projects to board readiness.</p>
            </div>
            <a href="{{ route('public.academics') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">Explore full curriculum &rarr;</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['bg' => '#D97706', 'title' => 'Pre-primary', 'sub' => 'Nursery to UKG', 'desc' => 'Play-based learning, phonics, stories, and foundational motor skills.'],
                ['bg' => '#0B7C8F', 'title' => 'Primary', 'sub' => 'Classes 1 to 5', 'desc' => 'Strong reading, mathematics, and curiosity through hands-on activities.'],
                ['bg' => '#1D4ED8', 'title' => 'Middle school', 'sub' => 'Classes 6 to 8', 'desc' => 'Science labs, coding & robotics basics, and public speaking.'],
                ['bg' => '#0A1237', 'title' => 'Senior school', 'sub' => 'Classes 9 to 12', 'desc' => 'Board preparation with mentoring, labs, and regular practice tests.'],
            ] as $wing)
                <a href="{{ route('public.academics') }}" class="group rounded-2xl p-6 text-white shadow-md transition hover:-translate-y-1" style="background: {{ $wing['bg'] }};">
                    <h3 class="font-display text-xl font-bold">{{ $wing['title'] }}</h3>
                    <p class="mt-1 text-xs font-semibold text-white/85">{{ $wing['sub'] }}</p>
                    <p class="mt-3 text-xs leading-relaxed text-white/90">{{ $wing['desc'] }}</p>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Why Choose Us --}}
    <section class="mt-16 border-y border-[var(--surface-border)] bg-[var(--surface-tint)] py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Why Families Trust Us</span>
                <h2 class="font-display mt-1 text-2xl font-bold text-[var(--text-primary)] sm:text-3xl">Facilities & care built for daily school life</h2>
            </div>
            <a href="{{ route('public.facilities') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">View all facilities &rarr;</a>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['title' => 'Smart Interactive Classrooms', 'desc' => '4K interactive panels, ergonomic seating, and bright, ventilated rooms for focused learning.'],
                ['title' => 'Modern Science & Robotics Labs', 'desc' => 'Dedicated Physics, Chemistry, Biology, Mathematics, and STEM robotics laboratories.'],
                ['title' => 'Safe GPS Campus & Transport', 'desc' => '24x7 CCTV surveillance, verified entry gates, and 22+ GPS-tracked buses with female attendants.'],
                ['title' => 'WhatsApp Parent Connect', 'desc' => 'Instant attendance alerts, fee receipts, circulars, and report cards delivered directly to parents.'],
                ['title' => '12,000+ Book Central Library', 'desc' => 'Curated print collection, periodicals, and quiet digital reading zones for research.'],
                ['title' => 'Sports, Yoga & Leadership', 'desc' => 'Cricket, football, basketball, music, debate, and NCC nurturing all-round confidence.'],
            ] as $feature)
                <div class="school-card school-card-hover p-6">
                    <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--brand-primary-soft)] text-[var(--brand-primary)]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-[var(--text-primary)]">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">{{ $feature['desc'] }}</p>
                </div>
            @endforeach
        </div>
        </div>
    </section>

    {{-- How Admission Works + Age Table & FAQ Split --}}
    <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
        <div class="rounded-2xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-6 sm:p-10">
            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <h2 class="font-display text-2xl font-bold text-[var(--text-primary)] sm:text-3xl">How admission works</h2>
                    <p class="mt-2 text-xs text-[var(--text-muted)] sm:text-sm">Four clear steps, and you hear from us on WhatsApp at each one.</p>

                    <ol class="mt-6 space-y-5">
                        @foreach ([
                            ['n' => '1', 'title' => 'Fill the online form', 'desc' => 'Student details, parent details and documents. Takes about 5 minutes.'],
                            ['n' => '2', 'title' => 'Get your application number', 'desc' => 'It arrives on WhatsApp right after you submit.'],
                            ['n' => '3', 'title' => 'Visit the school with your child', 'desc' => 'A short, friendly interaction with the principal and tour of the campus.'],
                            ['n' => '4', 'title' => 'Confirm the seat online', 'desc' => 'Complete fee payment securely with an instant digital receipt.'],
                        ] as $step)
                            <li class="flex items-start gap-3.5">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--brand-primary)] text-xs font-extrabold text-white">{{ $step['n'] }}</span>
                                <div>
                                    <p class="text-sm font-bold text-[var(--text-primary)]">{{ $step['title'] }}</p>
                                    <p class="mt-0.5 text-xs text-[var(--text-muted)]">{{ $step['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <a href="{{ route('public.apply') }}" class="btn-brand mt-7 inline-flex items-center rounded-xl px-5 py-3 text-xs font-bold">
                        Start your application &rarr;
                    </a>
                </div>

                <div class="space-y-6 lg:col-span-7">
                    {{-- Age & Seats Table --}}
                    <div class="overflow-hidden rounded-xl border border-[var(--surface-border)]">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[var(--brand-ink)] text-white">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Class</th>
                                    <th class="px-4 py-3 font-bold">Age (by 31 March)</th>
                                    <th class="px-4 py-3 font-bold">Seats</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-muted)]">
                                <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Nursery</td><td class="px-4 py-3">3+ years</td><td class="px-4 py-3 font-semibold">60</td></tr>
                                <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">LKG and UKG</td><td class="px-4 py-3">4+ and 5+ years</td><td class="px-4 py-3 font-semibold">40 each</td></tr>
                                <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Class 1 to 5</td><td class="px-4 py-3">6+ years onwards</td><td class="px-4 py-3 font-semibold">40 per section</td></tr>
                                <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Class 6 to 12</td><td class="px-4 py-3">Transfer Certificate</td><td class="px-4 py-3 font-semibold">Merit basis</td></tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- FAQ Accordion --}}
                    <div x-data="{ openIdx: 0 }" class="space-y-2.5">
                        @foreach ($faqs as $idx => $faq)
                            <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] overflow-hidden">
                                <button
                                    type="button"
                                    x-on:click="openIdx = openIdx === {{ $idx }} ? -1 : {{ $idx }}"
                                    :aria-expanded="(openIdx === {{ $idx }}).toString()"
                                    class="flex w-full items-center justify-between gap-4 px-4 py-3 text-left text-xs font-bold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]"
                                >
                                    <span>{{ $faq['q'] }}</span>
                                    <span class="text-sm font-bold text-[var(--brand-primary)]" x-text="openIdx === {{ $idx }} ? '−' : '+'">+</span>
                                </button>
                                <div x-show="openIdx === {{ $idx }}" x-cloak class="border-t border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-3 text-xs leading-relaxed text-[var(--text-muted)]">
                                    {{ $faq['a'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Latest Notices & Upcoming Events --}}
    <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Latest School Notices" subtitle="Official circulars & announcements">
                <x-slot:actions>
                    <a href="{{ route('public.notices') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">View All &rarr;</a>
                </x-slot:actions>
                <div class="space-y-3">
                    @foreach ($notices as $notice)
                        <a href="{{ route('public.notices.show', $notice) }}" class="block rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3.5 transition hover:border-[var(--brand-primary)]">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-bold text-[var(--text-primary)]">{{ $notice->title }}</p>
                                @if ($notice->is_emergency)
                                    <x-ui.badge variant="danger">Urgent</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-[var(--text-muted)]">{{ $notice->body }}</p>
                            <p class="mt-1.5 text-[11px] font-medium text-[var(--text-muted)]">{{ $notice->published_at?->format('d M Y') }}</p>
                        </a>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Upcoming Events & Calendar" subtitle="Academic activities & campus celebrations">
                <x-slot:actions>
                    <a href="{{ route('public.events') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">Full Calendar &rarr;</a>
                </x-slot:actions>
                <div class="space-y-3">
                    @foreach ($events as $event)
                        <div class="flex items-start gap-3.5 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3.5">
                            <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl text-white" style="background: var(--brand-primary);">
                                <span class="text-sm font-extrabold leading-none">{{ $event->event_date->format('d') }}</span>
                                <span class="text-[10px] font-semibold uppercase">{{ $event->event_date->format('M') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-[var(--text-primary)]">{{ $event->title }}</p>
                                    <x-ui.badge variant="primary">{{ ucfirst($event->type) }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-xs text-[var(--text-muted)]">{{ $event->venue ?? 'School Campus' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </section>

    {{-- Toppers Carousel --}}
    @if ($toppers->isNotEmpty())
        <section x-data="{ offset: 0, total: {{ $toppers->count() }} }" class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Board & Olympiad Stars</span>
                    <h2 class="font-display mt-1 text-2xl font-bold text-[var(--text-primary)] sm:text-3xl">Academic Toppers</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="offset = (offset - 1 + total) % total" aria-label="Previous topper" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] text-sm font-bold hover:bg-[var(--surface-muted)]">&larr;</button>
                    <button type="button" x-on:click="offset = (offset + 1) % total" aria-label="Next topper" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] text-sm font-bold hover:bg-[var(--surface-muted)]">&rarr;</button>
                    <a href="{{ route('public.achievements') }}" class="ml-2 text-xs font-bold text-[var(--brand-primary)] hover:underline">All Achievements &rarr;</a>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($toppers as $idx => $topper)
                    <div
                        x-show="{{ $toppers->count() }} <= 3 || ({{ $idx }} >= offset && {{ $idx }} < offset + 3) || (offset + 3 > total && {{ $idx }} < (offset + 3) % total)"
                        class="school-card school-card-hover flex items-center gap-4 p-5"
                    >
                        <img
                            src="{{ \App\Support\CmsMedia::url($topper->photo_path, 'images/demo/topper-' . (($idx % 6) + 1) . '.svg') }}"
                            alt="{{ $topper->student_name }}"
                            class="h-16 w-16 shrink-0 rounded-full object-cover"
                            loading="lazy"
                            width="64"
                            height="64"
                        >
                        <div class="min-w-0">
                            <p class="text-xl font-extrabold text-[var(--brand-primary)]">{{ number_format($topper->percentage, 1) }}%</p>
                            <p class="truncate text-sm font-bold text-[var(--text-primary)]">{{ $topper->student_name }}</p>
                            <p class="text-xs text-[var(--text-muted)]">{{ $topper->class_name }} &bull; {{ $topper->academic_year }}</p>
                            @if ($topper->rank_label)
                                <x-ui.badge variant="success" class="mt-1.5">{{ $topper->rank_label }}</x-ui.badge>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Photo Gallery Strip --}}
    @if ($galleryItems->isNotEmpty())
        <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Campus Life</span>
                    <h2 class="font-display mt-1 text-2xl font-bold text-[var(--text-primary)] sm:text-3xl">Life at Green Valley</h2>
                </div>
                <a href="{{ route('public.gallery') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">Open Full Gallery &rarr;</a>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                @foreach ($galleryItems as $idx => $item)
                    <a href="{{ route('public.gallery') }}" class="group relative overflow-hidden rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)]">
                        <img
                            src="{{ \App\Support\CmsMedia::url($item->image_path, 'images/demo/gallery-' . (($idx % 12) + 1) . '.svg') }}"
                            alt="{{ $item->caption ?? $item->album }}"
                            class="h-36 w-full object-cover transition duration-300 group-hover:scale-105"
                            loading="lazy"
                            width="320"
                            height="210"
                        >
                        <div class="p-2.5">
                            <p class="truncate text-xs font-bold text-[var(--text-primary)]">{{ $item->caption }}</p>
                            <p class="truncate text-[11px] text-[var(--text-muted)]">{{ $item->album }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Parent & Alumni Testimonials Slider --}}
    @if ($testimonials->isNotEmpty())
        <section x-data="{ active: 0, count: {{ $testimonials->count() }} }" class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Community Voices</span>
                    <h2 class="font-display mt-1 text-2xl font-bold text-[var(--text-primary)] sm:text-3xl">Parent & Alumni Testimonials</h2>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="active = (active - 1 + count) % count" aria-label="Previous testimonial" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] text-sm font-bold hover:bg-[var(--surface-muted)]">&larr;</button>
                    <button type="button" x-on:click="active = (active + 1) % count" aria-label="Next testimonial" class="flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] text-sm font-bold hover:bg-[var(--surface-muted)]">&rarr;</button>
                    <a href="{{ route('public.testimonials') }}" class="ml-2 text-xs font-bold text-[var(--brand-primary)] hover:underline">View All &rarr;</a>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($testimonials as $idx => $item)
                    <div
                        x-show="count <= 3 || ({{ $idx }} >= active && {{ $idx }} < active + 3) || (active + 3 > count && {{ $idx }} < (active + 3) % count)"
                        class="school-card flex flex-col justify-between p-6"
                    >
                        <div>
                            <div class="mb-3 flex gap-1 text-amber-500" aria-label="5 out of 5 stars">
                                @for ($s = 0; $s < ($item->rating ?? 5); $s++)
                                    <span>&#9733;</span>
                                @endfor
                            </div>
                            <p class="text-xs italic leading-relaxed text-[var(--text-muted)]">&ldquo;{{ $item->content }}&rdquo;</p>
                        </div>
                        <div class="mt-5 border-t border-[var(--surface-border)] pt-3">
                            <p class="text-xs font-bold text-[var(--text-primary)]">{{ $item->author_name }}</p>
                            <p class="text-[11px] text-[var(--text-muted)]">{{ $item->author_role }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Closing Call-to-Action Banner --}}
    <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6">
        <div class="overflow-hidden rounded-2xl px-6 py-10 text-white shadow-xl sm:px-12 sm:py-12" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary) 100%);">
            <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <h2 class="font-display text-2xl font-bold sm:text-3xl">Ready to Join Green Valley Public School?</h2>
                    <p class="mt-2 text-sm text-slate-200">Limited seats available for Nursery through Class 12 for Session {{ $school?->academic_year_label ?? '2026-27' }}. Apply online or schedule a campus tour today.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('public.apply') }}" class="rounded-xl bg-[var(--brand-accent)] px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:brightness-95">
                        Apply Now
                    </a>
                    <a href="{{ route('public.contact') }}" class="rounded-xl border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-semibold text-white hover:bg-white/20">
                        Book Campus Visit
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
