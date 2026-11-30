<x-layouts.public title="Contact Campus" metaDescription="Contact Green Valley Public School, Lucknow. Address, phone, WhatsApp click-to-chat, campus map, and online enquiry form.">
    @php
        $schoolPhone = $school->phone ?: '+91 98110 01100';
        $whatsappDigits = preg_replace('/\D+/', '', $schoolPhone) ?: '919811001100';
        $cityState = implode(', ', array_filter([$school->city ?: 'Lucknow', $school->state ?: 'Uttar Pradesh']));
    @endphp

    <section class="py-12 text-white" style="background: linear-gradient(135deg, var(--brand-ink) 0%, var(--brand-primary-dark) 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">{{ $school->name }}</span>
            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">Contact Our Campus</h1>
            <p class="mt-2 text-sm text-slate-200">Reach our admissions office, schedule a campus tour, or chat directly on WhatsApp.</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-5">
            <x-ui.card title="Campus Information">
                <div class="space-y-4 text-sm text-[var(--text-muted)]">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--brand-primary)]">Address</p>
                        <p class="mt-1 font-medium text-[var(--text-primary)]">
                            {{ $school->address ?: 'Sector 14, Gomti Nagar Extension' }}, {{ $cityState }} {{ $school->pincode ?: '226010' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--brand-primary)]">Phone</p>
                        <p class="mt-1"><a href="tel:{{ preg_replace('/\s+/', '', $schoolPhone) }}" class="font-semibold text-[var(--text-primary)] hover:text-[var(--brand-primary)]">{{ $schoolPhone }}</a></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--brand-primary)]">Email</p>
                        <p class="mt-1"><a href="mailto:{{ $school->email ?: 'office@greenvalley.edu.in' }}" class="font-semibold text-[var(--text-primary)] hover:text-[var(--brand-primary)]">{{ $school->email ?: 'office@greenvalley.edu.in' }}</a></p>
                    </div>
                    <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-muted)] p-4 text-xs">
                        <p class="font-bold text-[var(--text-primary)]">Working Hours</p>
                        <p class="mt-1">Mon &ndash; Fri: 8:00 AM to 2:30 PM IST</p>
                        <p>Saturday: 8:00 AM to 12:30 PM IST</p>
                        <p>Office Desk: 8:00 AM to 3:30 PM IST</p>
                    </div>

                    <a
                        href="https://wa.me/{{ $whatsappDigits }}?text={{ urlencode('Hello ' . $school->name . ', I have an enquiry.') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-xs font-bold text-white transition hover:bg-emerald-500"
                    >
                        Chat on WhatsApp Now
                    </a>
                </div>
            </x-ui.card>

            {{-- Campus Location Map Card --}}
            <div class="school-card overflow-hidden">
                <div class="bg-[var(--brand-primary-soft)] px-5 py-3">
                    <p class="text-xs font-extrabold text-[var(--brand-primary)]">Campus Location &bull; {{ $cityState }}</p>
                </div>
                <div class="p-5">
                    <div class="flex flex-col items-center justify-center rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-6 text-center">
                        <svg class="h-10 w-10 text-[var(--brand-primary)]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11a3 3 0 100-6 3 3 0 000 6z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        <p class="mt-2 text-sm font-bold text-[var(--text-primary)]">{{ $school->name }}</p>
                        <p class="mt-1 text-xs text-[var(--text-muted)]">Gomti Nagar Extension, {{ $cityState }}</p>
                        <a
                            href="https://maps.google.com/?q={{ urlencode($school->name . ' ' . $cityState) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-4 inline-flex items-center gap-1 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2 text-xs font-bold text-[var(--brand-primary)] hover:bg-[var(--surface-muted)]"
                        >
                            Open in Google Maps &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-7">
            <x-ui.card title="Send an Enquiry" subtitle="Our admissions desk will reply within 1 working day.">
                @if (session('status'))
                    <div class="mb-4 rounded-xl bg-emerald-500/10 p-3.5 text-xs font-semibold text-emerald-700">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('public.contact.submit') }}" class="space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input label="Your Name" name="name" :value="old('name')" required />
                        <x-ui.input label="Mobile Number" name="phone" :value="old('phone')" required placeholder="+9198XXXXXXXX" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input label="Email (Optional)" name="email" type="email" :value="old('email')" />
                        <x-ui.input label="Subject" name="subject" :value="old('subject')" placeholder="Admissions / Fee / General" />
                    </div>
                    <div>
                        <label for="contact-message" class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Message</label>
                        <textarea id="contact-message" name="message" rows="4" required class="w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap items-end gap-4">
                        @if ($captcha['image'])
                            <img src="{{ $captcha['image'] }}" alt="{{ $captcha['question'] }}" class="h-11 rounded-xl border border-[var(--surface-border)]">
                        @else
                            <span class="rounded-xl bg-[var(--surface-muted)] px-4 py-2.5 text-sm font-bold">{{ $captcha['question'] }}</span>
                        @endif
                        <div class="flex-1">
                            <x-ui.input label="Security Check ({{ $captcha['question'] }})" name="captcha" required />
                        </div>
                    </div>
                    <x-ui.button type="submit">Submit Enquiry</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.public>
