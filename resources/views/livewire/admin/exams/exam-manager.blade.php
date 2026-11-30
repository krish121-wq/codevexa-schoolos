<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--text-primary)]">Exams, Marks Entry &amp; Report Cards</h1>
        <p class="text-sm text-[var(--text-muted)]">Schedule terms, validate teacher marks entry, publish results &amp; generate branded PDF report cards.</p>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['exams' => 'Exam Schedule & Subjects', 'marks' => 'Marks Entry Grid', 'publish' => 'Results & Report Cards'] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $l }}</button>
        @endforeach
    </div>

    <div class="grid gap-3 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-4 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-xs font-semibold">Active Exam Term</label>
            <select wire:model.live="selectedExamId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                @foreach ($exams as $ex) <option value="{{ $ex->id }}">{{ $ex->name }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold">Class</label>
            <select wire:model.live="selectedClassId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
            </select>
        </div>
    </div>

    @if ($tab === 'exams')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Create Exam Schedule" class="lg:col-span-4">
                <form wire:submit="createExam" class="space-y-3">
                    <x-ui.input label="Exam Name" name="examName" wire:model="examName" required placeholder="Half Yearly Examination" />
                    <select wire:model="examType" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        <option value="unit_test">Unit Test</option>
                        <option value="half_yearly">Half Yearly</option>
                        <option value="annual">Annual Exam</option>
                    </select>
                    <x-ui.input label="Start Date" name="startDate" type="date" wire:model="startDate" required />
                    <x-ui.input label="End Date" name="endDate" type="date" wire:model="endDate" required />
                    <x-ui.button type="submit" class="w-full">Schedule Exam</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Configure Exam Papers for Class" class="lg:col-span-8 space-y-4">
                <form wire:submit="addExamSubject" class="grid gap-3 sm:grid-cols-4 items-end">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Subject</label>
                        <select wire:model="subjectId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2 text-xs">
                            <option value="">Select subject...</option>
                            @foreach ($subjects as $s) <option value="{{ $s->id }}">{{ $s->name }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Max Marks" name="maxMarks" type="number" wire:model="maxMarks" required />
                    <x-ui.input label="Pass Marks" name="passingMarks" type="number" wire:model="passingMarks" required />
                    <x-ui.button type="submit" size="sm">Add Paper</x-ui.button>
                </form>

                <div class="space-y-2 text-xs">
                    @foreach ($examSubjects as $es)
                        <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-3">
                            <span><strong>{{ $es->subject?->name }}</strong> &bull; Max {{ $es->max_marks }} (Pass {{ $es->passing_marks }})</span>
                            <x-ui.button size="sm" variant="secondary" wire:click="$set('selectedExamSubjectId', {{ $es->id }}); loadMarksGrid(); $set('tab', 'marks')">Enter Marks</x-ui.button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'marks')
        <x-ui.card title="Teacher Marks Entry" :subtitle="$activeEs ? $activeEs->subject?->name.' (Max '.$activeEs->max_marks.')' : 'Select an exam subject paper'">
            <div class="mb-4 flex flex-wrap gap-2">
                @foreach ($examSubjects as $es)
                    <x-ui.button size="sm" :variant="$selectedExamSubjectId === $es->id ? 'primary' : 'secondary'" wire:click="$set('selectedExamSubjectId', {{ $es->id }}); loadMarksGrid()">{{ $es->subject?->name }}</x-ui.button>
                @endforeach
            </div>

            @if ($isPublished)
                <div class="mb-4 rounded-xl bg-amber-500/10 p-3 text-xs font-semibold text-amber-700">Results are PUBLISHED and locked. Unpublish in the next tab to adjust marks.</div>
            @endif

            @if ($activeEs && $gridStudents->isNotEmpty())
                <form wire:submit="saveMarksGrid" class="space-y-2.5 text-xs">
                    @foreach ($gridStudents as $st)
                        <div class="grid gap-2 rounded-xl border border-[var(--surface-border)] p-3 sm:grid-cols-12 items-center">
                            <div class="sm:col-span-4 font-semibold">{{ $st->roll_no ? '#'.$st->roll_no.' ' : '' }}{{ $st->full_name }} ({{ $st->admission_no }})</div>
                            <div class="sm:col-span-3">
                                <input type="number" step="0.5" min="0" max="{{ $activeEs->max_marks }}" wire:model="marksObtained.{{ $st->id }}" placeholder="Marks / {{ $activeEs->max_marks }}" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-3">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="flex items-center gap-1.5"><input type="checkbox" wire:model="absents.{{ $st->id }}"> Absent</label>
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" wire:model="remarks.{{ $st->id }}" placeholder="Remarks..." class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-2.5">
                            </div>
                        </div>
                    @endforeach
                    <div class="pt-3 flex justify-end">
                        <x-ui.button type="submit">Validate &amp; Save Marks</x-ui.button>
                    </div>
                </form>
            @else
                <x-ui.empty-state title="Choose a subject paper above to load students" />
            @endif
        </x-ui.card>
    @else
        <x-ui.card title="Result Publication &amp; Bulk Report Cards">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold">Status:
                        @if ($isPublished)
                            <x-ui.badge variant="success">Published to Parents &amp; Public Lookup</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning">Draft (Hidden from Public Lookup)</x-ui.badge>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($isPublished)
                        <x-ui.button size="sm" variant="secondary" wire:click="unpublishResults">Unpublish (Revert Draft)</x-ui.button>
                        <x-ui.button size="sm" variant="accent" wire:click="downloadClassZip">Download All Class Report Cards (ZIP)</x-ui.button>
                    @endif
                    <x-ui.button size="sm" wire:click="publishResults">Compute Ranks &amp; Publish Results</x-ui.button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr><th class="py-2 pr-3">Rank</th><th class="py-2 pr-3">Student</th><th class="py-2 pr-3">Marks</th><th class="py-2 pr-3">%</th><th class="py-2 pr-3">Grade</th><th class="py-2">Outcome</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @forelse ($publishedResults as $res)
                            <tr>
                                <td class="py-2.5 pr-3 font-bold">#{{ $res->class_rank }}</td>
                                <td class="py-2.5 pr-3 font-semibold">{{ $res->student?->full_name }} ({{ $res->student?->admission_no }})</td>
                                <td class="py-2.5 pr-3">{{ $res->total_obtained }} / {{ $res->total_max }}</td>
                                <td class="py-2.5 pr-3 font-bold">{{ $res->percentage }}%</td>
                                <td class="py-2.5 pr-3">{{ $res->overall_grade }}</td>
                                <td class="py-2.5"><x-ui.badge :variant="$res->result_status === 'pass' ? 'success' : 'danger'">{{ strtoupper($res->result_status) }}</x-ui.badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-[var(--text-muted)]">Publish results to compute class ranks and generate PDF report cards.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>

