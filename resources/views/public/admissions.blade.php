<x-layouts.public title="Admissions 2026-27" metaDescription="Admissions Process, Eligibility, Fee Overview, Important Dates & Online Application Form at Green Valley Public School, Lucknow.">
    @php
        $faqs = [
            ['q' => 'What is the minimum age for Nursery and Class 1?', 'a' => 'As per NEP 2020, 3+ years for Nursery, 4+ for LKG, 5+ for UKG, and 6+ years for Class 1 as on 31st March 2026.'],
            ['q' => 'What documents are required at the time of admission?', 'a' => 'Birth Certificate, 4 passport-size photographs, Aadhaar copy (student & parent), previous class report card, and Transfer Certificate (for Class 2 onwards).'],
            ['q' => 'Is there an entrance test for admission?', 'a' => 'For Nursery to Class 1, there is an informal child-parent interaction. For Classes 2 to 11, a baseline proficiency assessment in English, Mathematics, and Science is conducted.'],
            ['q' => 'How do I get my Application Number?', 'a' => 'Immediately upon submitting the online admission form, a unique application number (e.g., GVS-2026-0001) is displayed and sent to your WhatsApp.'],
            ['q' => 'Can I pay the admission and tuition fees online?', 'a' => 'Yes! Fees can be paid securely online via UPI, Cards, or NetBanking through our Pay School Fees portal with instant PDF receipts.'],
            ['q' => 'Are sibling or merit scholarships available?', 'a' => 'Yes, we offer a 15% tuition fee concession for the second sibling and merit scholarships for students scoring 95%+ in Class 10 board exams.'],
            ['q' => 'Does the school offer mid-term transfers?', 'a' => 'Yes, subject to seat availability and submission of a valid Transfer Certificate from a recognized CBSE/ICSE/State board school.'],
            ['q' => 'What are the school timings?', 'a' => 'Monday to Friday: 8:00 AM to 2:30 PM. Saturday: 8:00 AM to 12:30 PM (for Classes 1–12). Nursery–UKG conclude at 12:30 PM daily.'],
            ['q' => 'Is school transport mandatory?', 'a' => 'No, transport is optional. Parents may opt for our GPS-tracked bus routes or arrange private drop-off/pick-up.'],
            ['q' => 'Whom should I contact for admission queries?', 'a' => 'Call our Admissions Desk at +91 98110 01100 or message us on WhatsApp Mon–Sat between 8:00 AM and 3:30 PM.'],
        ];
    @endphp

    <section class="py-12 text-white sm:py-14" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto flex max-w-7xl flex-col justify-between gap-6 px-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Session {{ $school->academic_year_label ?? '2026-27' }}</span>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">Admissions & Enrollment</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-200">Transparent 4-step admission process for Nursery to Class 12 at {{ $school->name }}, {{ $school->city }}.</p>
            </div>
            <a href="{{ route('public.apply') }}" class="inline-flex shrink-0 items-center rounded-xl bg-[var(--brand-accent)] px-6 py-3.5 text-sm font-extrabold text-slate-950 shadow-md hover:brightness-95">
                Fill Online Application Form &rarr;
            </a>
        </div>
    </section>

    <div class="mx-auto max-w-7xl space-y-14 px-4 py-12 sm:px-6">
        {{-- 4-Step Process --}}
        <section>
            <h2 class="mb-6 text-2xl font-extrabold text-[var(--text-primary)]">Admission Process Steps</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['step' => '01', 'title' => 'Online Application', 'desc' => 'Submit student & parent details online and receive an instant WhatsApp application number.'],
                    ['step' => '02', 'title' => 'Interaction / Assessment', 'desc' => 'Friendly campus interaction (Nursery–Class 1) or baseline assessment (Classes 2–11).'],
                    ['step' => '03', 'title' => 'Document Verification', 'desc' => 'Verify Birth Certificate, Transfer Certificate, and photographs at the Admissions Office.'],
                    ['step' => '04', 'title' => 'Fee Payment & Seat Lock', 'desc' => 'Pay admission fee online or at the school counter and receive your student ID.'],
                ] as $s)
                    <div class="school-card p-5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--brand-primary)] text-xs font-extrabold text-white">{{ $s['step'] }}</span>
                        <h3 class="mt-3 text-sm font-bold text-[var(--text-primary)]">{{ $s['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">{{ $s['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Important Dates & Eligibility --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Important Admission Dates (2026-27)">
                <div class="divide-y divide-[var(--surface-border)] text-xs">
                    @foreach ([
                        ['event' => 'Online Registration Opens', 'date' => '15 November 2026'],
                        ['event' => 'First Round Campus Interactions', 'date' => '12 December 2026'],
                        ['event' => 'First Merit List Declaration', 'date' => '22 December 2026'],
                        ['event' => 'Fee Submission Deadline (Round 1)', 'date' => '10 January 2027'],
                        ['event' => 'New Academic Session Begins', 'date' => '01 April 2027'],
                    ] as $d)
                        <div class="flex items-center justify-between py-3">
                            <span class="font-semibold text-[var(--text-primary)]">{{ $d['event'] }}</span>
                            <x-ui.badge variant="primary">{{ $d['date'] }}</x-ui.badge>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Eligibility Criteria (NEP 2020)">
                <div class="divide-y divide-[var(--surface-border)] text-xs">
                    @foreach ([
                        ['cls' => 'Nursery / Pre-Primary', 'req' => '3+ years as of 31 March 2026'],
                        ['cls' => 'LKG & UKG', 'req' => '4+ years (LKG) / 5+ years (UKG)'],
                        ['cls' => 'Class 1', 'req' => '6+ years as of 31 March 2026'],
                        ['cls' => 'Classes 2 to 9', 'req' => 'Previous class pass report card + Transfer Certificate'],
                        ['cls' => 'Class 11 (Science / Commerce / Humanities)', 'req' => 'Class 10 Board pass certificate (75%+ for Science)'],
                    ] as $e)
                        <div class="py-3">
                            <p class="font-bold text-[var(--text-primary)]">{{ $e['cls'] }}</p>
                            <p class="mt-0.5 text-[var(--text-muted)]">{{ $e['req'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        {{-- Fee Overview Table --}}
        <x-ui.card title="Annual & Monthly Fee Overview (2026-27)" subtitle="Transparent fee structure with zero hidden charges">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[var(--surface-border)] bg-[var(--surface-muted)] text-[var(--text-primary)]">
                        <tr>
                            <th class="px-4 py-3 font-bold">Grade / Wing</th>
                            <th class="px-4 py-3 font-bold">Admission Fee (One-Time)</th>
                            <th class="px-4 py-3 font-bold">Tuition Fee (Monthly)</th>
                            <th class="px-4 py-3 font-bold">Annual Charges</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)] text-[var(--text-muted)]">
                        <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Pre-Primary (Nursery – UKG)</td><td class="px-4 py-3">Rs. 12,000</td><td class="px-4 py-3">Rs. 2,800</td><td class="px-4 py-3">Rs. 4,500</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Primary (Classes 1 – 5)</td><td class="px-4 py-3">Rs. 15,000</td><td class="px-4 py-3">Rs. 3,400</td><td class="px-4 py-3">Rs. 5,500</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Middle (Classes 6 – 8)</td><td class="px-4 py-3">Rs. 18,000</td><td class="px-4 py-3">Rs. 4,100</td><td class="px-4 py-3">Rs. 6,500</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Secondary (Classes 9 – 10)</td><td class="px-4 py-3">Rs. 20,000</td><td class="px-4 py-3">Rs. 4,800</td><td class="px-4 py-3">Rs. 7,500</td></tr>
                        <tr><td class="px-4 py-3 font-semibold text-[var(--text-primary)]">Senior Secondary (Classes 11 – 12)</td><td class="px-4 py-3">Rs. 22,000</td><td class="px-4 py-3">Rs. 5,400</td><td class="px-4 py-3">Rs. 8,500</td></tr>
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{-- 10 FAQs --}}
        <section id="faq">
            <h2 class="mb-6 text-2xl font-extrabold text-[var(--text-primary)]">Admissions Frequently Asked Questions</h2>
            <div x-data="{ openIdx: 0 }" class="grid gap-3 md:grid-cols-2">
                @foreach ($faqs as $idx => $faq)
                    <div class="school-card overflow-hidden">
                        <button type="button" x-on:click="openIdx = openIdx === {{ $idx }} ? -1 : {{ $idx }}" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left text-xs font-bold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">
                            <span>{{ $faq['q'] }}</span>
                            <span class="text-base font-bold text-[var(--brand-primary)]" x-text="openIdx === {{ $idx }} ? '−' : '+'">+</span>
                        </button>
                        <div x-show="openIdx === {{ $idx }}" x-cloak class="border-t border-[var(--surface-border)] px-5 py-3.5 text-xs leading-relaxed text-[var(--text-muted)]">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.public>

