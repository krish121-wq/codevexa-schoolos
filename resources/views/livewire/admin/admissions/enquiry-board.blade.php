<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-[var(--text-primary)]">Admissions &amp; Enquiry CRM</h1>
            <p class="mt-0.5 text-sm text-[var(--text-muted)]">Kanban admission pipeline, automated WhatsApp updates &amp; 1-click student conversion.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="$set('tab', 'pipeline')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'pipeline' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">
                Admission Pipeline ({{ $admissions->count() }})
            </button>
            <button type="button" wire:click="$set('tab', 'enquiries')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'enquiries' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">
                Enquiries CRM ({{ $enquiries->count() }})
            </button>
        </div>
    </div>

    @if ($tab === 'pipeline')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search by name or application no (e.g. GVS-0001)..." class="min-h-[42px] w-full max-w-sm rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3.5 text-sm">
            <a href="{{ route('public.apply') }}" target="_blank" class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2 text-xs font-semibold text-[var(--brand-primary)] hover:bg-[var(--surface-muted)]">Open Public Apply Form &rarr;</a>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($stages as $stage)
                @php
                    $items = $admissions->filter(fn ($a) => $a->stage === $stage);
                @endphp
                <div class="school-card flex flex-col p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-[var(--text-primary)]">{{ $stage->label() }}</span>
                        <x-ui.badge :variant="$stage->badgeVariant()">{{ $items->count() }}</x-ui.badge>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($items as $item)
                            <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[11px] font-bold text-[var(--brand-primary)]">{{ $item->application_no }}</span>
                                        <p class="text-sm font-semibold text-[var(--text-primary)]">{{ $item->applicant_name }}</p>
                                        <p class="text-xs text-[var(--text-muted)]">{{ $item->class_applied_for }} &bull; {{ $item->guardian_name ?: 'Parent' }}</p>
                                    </div>
                                    <x-ui.button size="sm" variant="secondary" wire:click="selectAdmission({{ $item->id }})">Manage</x-ui.button>
                                </div>
                                @if ($item->convertedStudent)
                                    <p class="mt-2 text-[11px] font-semibold text-emerald-600">Enrolled: {{ $item->convertedStudent->admission_no }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-[var(--text-muted)]">No applications in this stage.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Record Walk-in / Phone Enquiry" class="lg:col-span-4">
                <form wire:submit="createEnquiry" class="space-y-3.5">
                    <x-ui.input label="Applicant Name" name="enqName" wire:model="enqName" required />
                    <x-ui.input label="Class Interested In" name="enqClass" wire:model="enqClass" required placeholder="e.g. Class 4" />
                    <x-ui.input label="Parent Phone" name="enqPhone" wire:model="enqPhone" required placeholder="+9198XXXXXXXX" />
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold">Source</label>
                        <select wire:model="enqSource" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="walk-in">Walk-in</option>
                            <option value="phone">Phone Call</option>
                            <option value="website">Website</option>
                            <option value="referral">Referral</option>
                        </select>
                    </div>
                    <x-ui.input label="Follow-up Reminder" name="enqFollowUp" type="datetime-local" wire:model="enqFollowUp" />
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold">Notes</label>
                        <textarea wire:model="enqNotes" rows="3" class="w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 py-2 text-xs"></textarea>
                    </div>
                    <x-ui.button type="submit" class="w-full">Save Enquiry</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Enquiry Follow-up Queue" class="lg:col-span-8">
                @if ($enquiries->isEmpty())
                    <x-ui.empty-state title="No enquiries yet" description="Walk-in and phone enquiries appear here for counselor follow-up." />
                @else
                    <div class="space-y-3">
                        @foreach ($enquiries as $enq)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                                <div>
                                    <p class="text-sm font-bold text-[var(--text-primary)]">{{ $enq->applicant_name }} <span class="text-xs font-normal text-[var(--text-muted)]">({{ $enq->class_applied_for }})</span></p>
                                    <p class="text-xs text-[var(--text-muted)]">Phone: {{ $enq->phone ?? '-' }} &bull; Source: {{ ucfirst((string) $enq->source) }} @if ($enq->follow_up_at) &bull; Follow-up: {{ $enq->follow_up_at->format('d M, h:i A') }} @endif</p>
                                    @if ($enq->notes)
                                        <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $enq->notes }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    <select wire:change="updateEnquiryStage({{ $enq->id }}, $event.target.value)" class="rounded-lg border border-[var(--surface-border)] bg-[var(--surface-card)] px-2.5 py-1.5 text-xs">
                                        @foreach (['new', 'contacted', 'visited', 'applied', 'closed'] as $st)
                                            <option value="{{ $st }}" @selected($enq->stage === $st)>{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>
    @endif

    <x-ui.modal name="admission-detail" title="Application Review &amp; Conversion" maxWidth="max-w-2xl">
        @if ($selectedAdmission)
            <div class="space-y-4 text-xs">
                <div class="grid gap-3 rounded-xl bg-[var(--surface-bg)] p-4 sm:grid-cols-2">
                    <p><strong>Application No:</strong> {{ $selectedAdmission->application_no }}</p>
                    <p><strong>Stage:</strong> {{ $selectedAdmission->stage->label() }}</p>
                    <p><strong>Applicant:</strong> {{ $selectedAdmission->applicant_name }}</p>
                    <p><strong>Class Applied:</strong> {{ $selectedAdmission->class_applied_for }}</p>
                    <p><strong>Guardian:</strong> {{ $selectedAdmission->guardian_name }} ({{ $selectedAdmission->guardian_phone ?? '-' }})</p>
                    <p><strong>Previous School:</strong> {{ $selectedAdmission->previous_school ?: 'N/A' }}</p>
                </div>

                @if ($selectedDocs !== [])
                    <div>
                        <p class="mb-1.5 font-semibold text-[var(--text-primary)]">Uploaded Documents (Signed Vault Links)</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($selectedDocs as $doc)
                                @if ($doc['url'])
                                    <a href="{{ $doc['url'] }}" target="_blank" class="rounded-lg border border-[var(--surface-border)] px-3 py-1.5 font-semibold text-[var(--brand-primary)] hover:bg-[var(--surface-muted)]">
                                        {{ $doc['name'] }} &nearr;
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! $selectedAdmission->isConverted())
                    <div>
                        <label class="mb-1 block font-semibold">Review Remarks (Sent via WhatsApp when updating stage)</label>
                        <input type="text" wire:model="stageRemarks" placeholder="e.g. Interview scheduled for Friday 10:00 AM" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-3">
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach (['under_review' => 'Under Review', 'interview' => 'Interview / Test', 'approved' => 'Approve', 'rejected' => 'Reject'] as $key => $label)
                            <x-ui.button size="sm" :variant="$key === 'rejected' ? 'danger' : ($key === 'approved' ? 'accent' : 'secondary')" wire:click="updateStage({{ $selectedAdmission->id }}, '{{ $key }}')">
                                {{ $label }}
                            </x-ui.button>
                        @endforeach
                    </div>

                    @if ($selectedAdmission->stage === \App\Enums\AdmissionStage::Approved)
                        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/5 p-4 space-y-3">
                            <p class="font-bold text-emerald-700">Ready for Enrollment &mdash; 1-Click Student Conversion</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block font-semibold">Assign Class</label>
                                    <select wire:model="convertClassId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2.5">
                                        @foreach ($classes as $cls)
                                            <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Academic Year</label>
                                    <select wire:model="convertYearId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2.5">
                                        @foreach ($years as $yr)
                                            <option value="{{ $yr->id }}">{{ $yr->label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <x-ui.button type="button" wire:click="convertToStudent({{ $selectedAdmission->id }})">Convert to Student Record</x-ui.button>
                        </div>
                    @endif
                @endif
            </div>
        @endif
    </x-ui.modal>
</div>

