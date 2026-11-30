<x-layouts.public title="Online Admission Form">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-6">
            <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">{{ $school->name }}</span>
            <h1 class="mt-1 text-2xl font-extrabold text-[var(--text-primary)] sm:text-3xl">Online Admission Application ({{ $school->academic_year_label }})</h1>
        </div>
        @if (session('application_no'))
            <x-ui.card title="Application Submitted Successfully!" class="border-emerald-500/40">
                <div class="space-y-4 text-sm">
                    <p>Dear Parent, the admission application for <strong>{{ session('applicant_name') }}</strong> has been received by <strong>{{ $school->name }}</strong>.</p>
                    <div class="rounded-2xl bg-emerald-500/10 p-5 text-center">
                        <p class="text-xs font-semibold uppercase text-emerald-700">Your Unique Application Number</p>
                        <p class="mt-1 text-3xl font-extrabold tracking-tight text-emerald-700">{{ session('application_no') }}</p>
                    </div>
                    <p class="text-xs text-[var(--text-muted)]">An instant confirmation with your application number has been queued via WhatsApp.</p>
                    <a href="{{ route('public.home') }}" class="btn-brand inline-block rounded-xl px-5 py-2.5 text-xs font-semibold">Return to Home</a>
                </div>
            </x-ui.card>
        @else
            <x-ui.card title="Online Admission Application ({{ $school->academic_year_label }})" subtitle="{{ $school->name }} &bull; Instant WhatsApp Application No.">
                <form method="POST" action="{{ route('public.apply.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input label="Student Full Name" name="applicant_name" :value="old('applicant_name')" required />
                        <x-ui.input label="Date of Birth" name="dob" type="date" :value="old('dob')" required />
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Gender</label>
                            <select name="gender" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Class Applying For</label>
                            <select name="class_applied_for" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls }}">{{ $cls }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-ui.input label="Previous School (If applicable)" name="previous_school" :value="old('previous_school')" />
                        <x-ui.input label="Previous Class Passed" name="previous_class" :value="old('previous_class')" />
                    </div>

                    <div class="border-t border-[var(--surface-border)] pt-4">
                        <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-[var(--brand-primary)]">Parent / Guardian Details</h3>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input label="Parent / Guardian Name" name="guardian_name" :value="old('guardian_name')" required />
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Relation</label>
                                <select name="guardian_relation" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                                    <option value="father">Father</option>
                                    <option value="mother">Mother</option>
                                    <option value="guardian">Guardian</option>
                                </select>
                            </div>
                            <x-ui.input label="WhatsApp Mobile Number" name="guardian_phone" :value="old('guardian_phone')" required placeholder="+9198XXXXXXXX" />
                            <x-ui.input label="Email (Optional)" name="guardian_email" type="email" :value="old('guardian_email')" />
                            <div class="sm:col-span-2">
                                <x-ui.input label="Residential Address" name="address" :value="old('address')" required />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Birth Certificate / Transfer Document (PDF/JPG/PNG, max 4MB)</label>
                        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" class="text-xs text-[var(--text-muted)]">
                        @error('document') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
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

                    <label class="flex items-start gap-2 text-xs text-[var(--text-muted)]">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5">
                        <span>I consent to {{ $school->name }} processing student &amp; parent data under DPDP Act guidelines and receiving WhatsApp admission updates.</span>
                    </label>
                    @error('consent') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                    <x-ui.button type="submit" size="lg" class="w-full">Submit Online Application</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.public>

