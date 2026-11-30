<x-layouts.public :title="$page?->meta_title ?: ($page?->title ?? ucfirst(str_replace('-', ' ', $slug)))" :metaDescription="$page?->meta_description">
    @php
        $cmsBody = $page?->content_json['body'] ?? null;
        $cmsHtml = is_array($page?->content_json) && isset($page->content_json[0]['html']) ? $page->content_json[0]['html'] : null;
    @endphp

    {{-- Page Hero Banner --}}
    <section class="py-12 text-white sm:py-14" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ $page?->title ?? match ($slug) {
                    'about' => 'About Our School',
                    'academics' => 'Academics & Curriculum',
                    'facilities' => 'Campus Facilities',
                    'privacy-policy' => 'Privacy Policy',
                    'terms' => 'Terms & Conditions',
                    default => ucfirst(str_replace('-', ' ', $slug)),
                } }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-200">
                {{ $school->tagline ?? 'Shaping Curious Minds Since 1998' }} &bull; {{ $school->city }}, {{ $school->state }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-12 sm:px-6">
        {{-- CMS Editable Overview --}}
        @if ($cmsBody || $cmsHtml)
            <div class="school-card p-6 sm:p-10">
                <div class="prose max-w-none space-y-4 text-sm leading-relaxed text-[var(--text-muted)]">
                    @if ($cmsBody)
                        {!! nl2br(e($cmsBody)) !!}
                    @elseif ($cmsHtml)
                        {!! $cmsHtml !!}
                    @endif
                </div>
            </div>
        @endif

        @if ($slug === 'about')
            {{-- History, Vision & Mission --}}
            <div class="grid gap-6 md:grid-cols-3">
                <div class="school-card p-6">
                    <span class="inline-flex rounded-lg bg-[var(--brand-primary-soft)] px-3 py-1 text-xs font-bold text-[var(--brand-primary)]">Since 1998</span>
                    <h2 class="mt-3 text-lg font-extrabold text-[var(--text-primary)]">Our History</h2>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                        Founded in 1998 in Lucknow, Uttar Pradesh with just 85 students, Green Valley Public School has grown into a premier CBSE K-12 institution serving over 1,250 learners with modern STEM labs, digital classrooms, and value-based education.
                    </p>
                </div>
                <div class="school-card p-6">
                    <span class="inline-flex rounded-lg bg-amber-500/15 px-3 py-1 text-xs font-bold text-amber-700">Our Vision</span>
                    <h2 class="mt-3 text-lg font-extrabold text-[var(--text-primary)]">Future-Ready Learners</h2>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                        To empower every child with intellectual curiosity, scientific temper, ethical integrity, and global competence while staying rooted in Indian values.
                    </p>
                </div>
                <div class="school-card p-6">
                    <span class="inline-flex rounded-lg bg-emerald-500/15 px-3 py-1 text-xs font-bold text-emerald-700">Our Mission</span>
                    <h2 class="mt-3 text-lg font-extrabold text-[var(--text-primary)]">Holistic Excellence</h2>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                        To deliver experiential NEP 2020 learning, personalized mentorship, safe campus infrastructure, and transparent real-time partnership with parents.
                    </p>
                </div>
            </div>

            {{-- Principal's Message --}}
            <section id="principal" class="school-card overflow-hidden p-6 sm:p-10">
                <div class="grid items-center gap-8 md:grid-cols-12">
                    <div class="md:col-span-4">
                        <img src="{{ asset('images/demo/staff-principal.jpg') }}" alt="Dr. Meera Sharma, Principal" class="mx-auto h-56 w-56 rounded-2xl object-cover shadow-md">
                    </div>
                    <div class="md:col-span-8">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">Principal's Message</span>
                        <h2 class="mt-1 text-2xl font-extrabold text-[var(--text-primary)]">Dr. Meera Sharma, Ph.D. (Education)</h2>
                        <p class="mt-4 text-sm leading-relaxed text-[var(--text-muted)]">
                            &ldquo;At Green Valley Public School, we believe every child carries unique potential waiting to be discovered. Education is not merely about memorizing facts for examinations; it is about nurturing critical thinking, empathy, resilience, and a lifelong love for learning.&rdquo;
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-[var(--text-muted)]">
                            &ldquo;With our dedicated faculty, modern STEM and Smart Classrooms, and real-time parent communication, we ensure every student feels supported, challenged, and inspired every single day.&rdquo;
                        </p>
                    </div>
                </div>
            </section>

            {{-- Management & Leadership --}}
            @if ($staff->isNotEmpty())
                <section>
                    <div class="mb-6 flex items-end justify-between">
                        <div>
                            <h2 class="text-2xl font-extrabold text-[var(--text-primary)]">Management & Leadership</h2>
                            <p class="text-xs text-[var(--text-muted)]">Experienced educators guiding academic and co-curricular excellence</p>
                        </div>
                        <a href="{{ route('public.staff') }}" class="text-xs font-bold text-[var(--brand-primary)] hover:underline">Full Faculty Directory &rarr;</a>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($staff->take(4) as $idx => $member)
                            <div class="school-card p-5">
                                <img src="{{ \App\Support\CmsMedia::url($member->photo_path, 'images/demo/staff-' . (($idx % 8) + 1) . '.svg') }}" alt="{{ $member->name }}" class="h-16 w-16 rounded-xl object-cover">
                                <p class="mt-3 text-sm font-bold text-[var(--text-primary)]">{{ $member->name }}</p>
                                <p class="text-xs font-semibold text-[var(--brand-primary)]">{{ $member->designation }}</p>
                                @if ($member->qualification)
                                    <p class="text-[11px] text-[var(--text-muted)]">{{ $member->qualification }}</p>
                                @endif
                                @if ($member->bio)
                                    <p class="mt-2 text-xs text-[var(--text-muted)]">{{ $member->bio }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif

        @if ($slug === 'academics')
            {{-- Curriculum & Teaching Approach --}}
            <div class="grid gap-6 md:grid-cols-2">
                <div class="school-card p-6">
                    <h2 class="text-lg font-extrabold text-[var(--text-primary)]">CBSE & NEP 2020 Curriculum</h2>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                        Our academic framework follows the CBSE syllabus enriched with National Education Policy (NEP 2020) experiential pedagogy across Foundational (Nursery–Class 2), Preparatory (Classes 3–5), Middle (Classes 6–8), and Secondary/Senior Secondary (Classes 9–12) stages.
                    </p>
                </div>
                <div class="school-card p-6">
                    <h2 class="text-lg font-extrabold text-[var(--text-primary)]">Teaching Approach & Co-Curricular</h2>
                    <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                        We blend project-based STEM learning, AI & coding clubs, Olympiad preparation, debate, performing arts, and daily sports to build balanced 21st-century skills.
                    </p>
                </div>
            </div>

            {{-- Classes Offered --}}
            <div class="school-card p-6 sm:p-8">
                <h2 class="mb-4 text-xl font-extrabold text-[var(--text-primary)]">Classes & Programs Offered</h2>
                <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($classes as $cls)
                        <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-4 py-3">
                            <p class="text-xs font-bold text-[var(--text-primary)]">{{ $cls->displayName() }}</p>
                            <p class="text-[11px] text-[var(--text-muted)]">Capacity: {{ $cls->capacity ?? 40 }} Students</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($slug === 'facilities')
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['img' => 'images/demo/facility-library.jpg', 'title' => 'Central Library', 'desc' => '12,000+ books, encyclopedias, periodicals, and a quiet digital reading zone for research and self-study.'],
                    ['img' => 'images/demo/facility-science-lab.jpg', 'title' => 'Science & Robotics Labs', 'desc' => 'Fully equipped Physics, Chemistry, Biology, and Atal-style STEM Robotics laboratories.'],
                    ['img' => 'images/demo/facility-computer-lab.jpg', 'title' => 'Computer & AI Lab', 'desc' => '60+ high-speed workstations with fiber internet, Python/Scratch coding, and digital literacy modules.'],
                    ['img' => 'images/demo/facility-sports.jpg', 'title' => 'Sports & Athletics Complex', 'desc' => 'Lush cricket & football grounds, basketball courts, indoor badminton, and daily yoga sessions.'],
                    ['img' => 'images/demo/facility-transport.jpg', 'title' => 'GPS-Enabled Transport', 'desc' => '22+ air-conditioned and standard buses covering Lucknow routes with CCTV and female attendants.'],
                    ['img' => 'images/demo/facility-smart-class.jpg', 'title' => 'Smart Classrooms & Safety', 'desc' => '4K interactive smart boards, RO drinking water, infirmary with nurse, and 24x7 CCTV campus security.'],
                ] as $fac)
                    <div class="school-card school-card-hover overflow-hidden">
                        <img src="{{ asset($fac['img']) }}" alt="{{ $fac['title'] }}" class="h-48 w-full object-cover" loading="lazy">
                        <div class="p-5">
                            <h2 class="text-base font-extrabold text-[var(--text-primary)]">{{ $fac['title'] }}</h2>
                            <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">{{ $fac['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
