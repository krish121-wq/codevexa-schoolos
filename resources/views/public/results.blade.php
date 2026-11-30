<x-layouts.public title="Check Exam Results">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 space-y-6">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">{{ $school->name }}</span>
            <h1 class="mt-1 text-2xl font-extrabold text-[var(--text-primary)] sm:text-3xl">Check Student Exam Result</h1>
        </div>
        <x-ui.card title="Verified Digital Marksheet Lookup" subtitle="Enter Exam Term, Roll/Admission No & Date of Birth">
            <form method="POST" action="{{ route('public.results.lookup') }}" class="space-y-4">
                @csrf
                <div class="hidden" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold">Exam Term</label>
                        <select name="exam_id" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @forelse ($exams as $ex)
                                <option value="{{ $ex->id }}">{{ $ex->name }}</option>
                            @empty
                                <option value="">No published exams yet</option>
                            @endforelse
                        </select>
                    </div>
                    <x-ui.input label="Roll No or Admission No" name="identifier" :value="old('identifier')" required placeholder="e.g. GVS-0001 or 12" />
                    <x-ui.input label="Date of Birth" name="dob" type="date" :value="old('dob')" required />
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
                    <x-ui.button type="submit" size="lg">View Result</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @if ($result)
            <x-ui.card title="{{ $result->exam?->name }} — {{ $result->student?->full_name }}" subtitle="Admission No: {{ $result->student?->admission_no }} &bull; {{ $result->student?->schoolClass?->displayName() }}">
                <x-slot:actions>
                    <a href="{{ route('public.results.pdf', ['result' => $result->id]) }}" class="btn-brand rounded-xl px-4 py-2 text-xs font-semibold">
                        Download Report Card PDF
                    </a>
                </x-slot:actions>

                <div class="mb-4 grid gap-3 sm:grid-cols-4 text-center">
                    <div class="rounded-xl bg-[var(--surface-bg)] p-3"><p class="text-[11px] text-[var(--text-muted)]">Total</p><p class="text-base font-bold">{{ $result->total_obtained }} / {{ $result->total_max }}</p></div>
                    <div class="rounded-xl bg-[var(--surface-bg)] p-3"><p class="text-[11px] text-[var(--text-muted)]">Percentage</p><p class="text-base font-bold">{{ $result->percentage }}%</p></div>
                    <div class="rounded-xl bg-[var(--surface-bg)] p-3"><p class="text-[11px] text-[var(--text-muted)]">Grade / Rank</p><p class="text-base font-bold">{{ $result->overall_grade }} (#{{ $result->class_rank }})</p></div>
                    <div class="rounded-xl bg-[var(--surface-bg)] p-3"><p class="text-[11px] text-[var(--text-muted)]">Outcome</p><x-ui.badge :variant="$result->result_status === 'pass' ? 'success' : 'danger'">{{ strtoupper($result->result_status) }}</x-ui.badge></div>
                </div>

                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[var(--surface-border)] uppercase text-[var(--text-muted)]">
                        <tr><th class="py-2">Subject</th><th class="py-2 text-center">Max</th><th class="py-2 text-center">Obtained</th><th class="py-2 text-center">Grade</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @foreach ($marks as $m)
                            <tr>
                                <td class="py-2.5 font-semibold">{{ $m->examSubject?->subject?->name }}</td>
                                <td class="py-2.5 text-center">{{ $m->examSubject?->max_marks }}</td>
                                <td class="py-2.5 text-center">{{ $m->is_absent ? 'AB' : $m->marks_obtained }}</td>
                                <td class="py-2.5 text-center font-bold">{{ $m->grade }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.card>
        @endif
    </div>
</x-layouts.public>

