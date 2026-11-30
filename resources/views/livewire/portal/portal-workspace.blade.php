<div class="space-y-6">
    @if ($children->count() > 1)
        <div class="school-card flex flex-wrap items-center justify-between gap-3 p-4">
            <span class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)]">Switch Child Profile</span>
            <div class="flex flex-wrap gap-2">
                @foreach ($children as $child)
                    <button
                        type="button"
                        wire:click="switchChild({{ $child->id }})"
                        class="min-h-[44px] rounded-xl px-4 text-xs font-bold cursor-pointer {{ $student?->id === $child->id ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-bg)] text-[var(--text-primary)]' }}"
                    >
                        {{ $child->full_name }} ({{ $child->schoolClass?->name ?? '-' }})
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($isTeacher)
        <x-ui.card title="Teacher Quick Workspace" subtitle="Today's classes &amp; quick academic actions">
            <div class="grid gap-3 sm:grid-cols-3">
                <a href="{{ route('admin.attendance') }}" class="min-h-[56px] flex items-center justify-between rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-4 py-3 text-sm font-bold hover:border-[var(--brand-primary)]">
                    <span>Mark Class Attendance</span><span>&rarr;</span>
                </a>
                <a href="{{ route('admin.exams') }}" class="min-h-[56px] flex items-center justify-between rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-4 py-3 text-sm font-bold hover:border-[var(--brand-primary)]">
                    <span>Enter Exam Marks</span><span>&rarr;</span>
                </a>
                <a href="{{ route('admin.academics') }}" class="min-h-[56px] flex items-center justify-between rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-4 py-3 text-sm font-bold hover:border-[var(--brand-primary)]">
                    <span>Post Homework</span><span>&rarr;</span>
                </a>
            </div>
            @if ($teacherClasses->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($teacherClasses as $tc)
                        <x-ui.badge variant="primary">{{ $tc->displayName() }} ({{ $tc->students_count }} students)</x-ui.badge>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($student)
        <div class="school-card flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <p class="text-xs font-bold uppercase text-[var(--brand-primary)]">{{ $student->admission_no }} &bull; {{ $student->schoolClass?->displayName() ?? '-' }}</p>
                <h1 class="mt-1 text-2xl font-bold text-[var(--text-primary)]">{{ $student->full_name }}</h1>
                <p class="text-xs text-[var(--text-muted)]">Roll No: {{ $student->roll_no ?? '-' }} &bull; Blood Group: {{ $student->blood_group ?? '-' }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-[var(--text-muted)]">Outstanding Fee Dues</p>
                <p class="text-xl font-extrabold {{ $openDuesTotal > 0 ? 'text-red-600' : 'text-emerald-600' }}">&#8377;{{ number_format($openDuesTotal, 2) }}</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach ([
                'overview' => 'Overview',
                'fees' => 'Fees & Receipts',
                'attendance' => 'Attendance & Leave',
                'results' => 'Results',
                'academics' => 'Homework & Timetable',
                'notices' => 'Notices & Helpdesk',
            ] as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')" class="min-h-[44px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $key ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $label }}</button>
            @endforeach
        </div>

        @if ($tab === 'overview')
            <div class="grid gap-4 sm:grid-cols-3">
                @php
                    $attTotal = $attendance->count();
                    $attPres = $attendance->filter(fn ($e) => in_array($e->status->value, ['present', 'late']))->count();
                    $attPct = $attTotal > 0 ? round(($attPres / $attTotal) * 100, 1) : 100;
                @endphp
                <x-ui.kpi label="Attendance (Recent 30)" :value="$attPct.'%'" variant="primary" />
                <x-ui.kpi label="Pending Homework" :value="(string) $homework->count()" variant="accent" />
                <x-ui.kpi label="Published Results" :value="(string) $results->count()" variant="success" />
            </div>

            @if ($idCard)
                <x-ui.card title="Verified Student ID Card">
                    <p class="text-xs text-[var(--text-muted)]">Certificate / Card No: <strong>{{ $idCard->certificate_no }}</strong> &bull;
                        <a href="{{ route('public.certificate.verify', ['hash' => $idCard->verification_hash]) }}" target="_blank" class="text-[var(--brand-primary)] underline">Verify QR Authenticity &nearr;</a>
                    </p>
                </x-ui.card>
            @endif
        @elseif ($tab === 'fees')
            <div class="space-y-4">
                <x-ui.card title="Fee Invoices">
                    <div class="space-y-3 text-xs">
                        @forelse ($invoices as $inv)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                                <div>
                                    <p class="text-sm font-bold">{{ $inv->invoice_no }} &bull; {{ $inv->billing_period }}</p>
                                    <p class="text-[var(--text-muted)]">Due: {{ $inv->due_date->format('d M Y') }} &bull; Balance: &#8377;{{ number_format($inv->balanceDue(), 2) }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ui.badge :variant="$inv->status->badgeVariant()">{{ $inv->status->label() }}</x-ui.badge>
                                    @if ($inv->balanceDue() > 0 && $inv->payment_link_token)
                                        <a href="{{ route('public.pay.checkout', ['token' => $inv->payment_link_token]) }}" class="btn-brand min-h-[44px] inline-flex items-center rounded-xl px-4 text-xs font-bold">Pay Now</a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <x-ui.empty-state title="No fee invoices available" />
                        @endforelse
                    </div>
                </x-ui.card>

                <x-ui.card title="Payment Receipts">
                    <div class="space-y-2 text-xs">
                        @foreach ($payments as $p)
                            <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-3.5">
                                <span><strong>{{ $p->receipt_no }}</strong> &bull; &#8377;{{ number_format($p->amount, 2) }} ({{ strtoupper($p->payment_mode) }}) &bull; {{ $p->paid_at->format('d M Y') }}</span>
                                @if (isset($receiptLinks[$p->id]))
                                    <a href="{{ $receiptLinks[$p->id] }}" target="_blank" class="rounded-lg border border-[var(--surface-border)] px-3 py-1.5 font-semibold text-[var(--brand-primary)]">Download PDF</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        @elseif ($tab === 'attendance')
            <div class="grid gap-6 lg:grid-cols-12">
                <x-ui.card title="Apply for Student Leave" class="lg:col-span-5">
                    <form wire:submit="submitLeave" class="space-y-3">
                        <x-ui.input label="From Date" name="leaveFrom" type="date" wire:model="leaveFrom" required />
                        <x-ui.input label="To Date" name="leaveTo" type="date" wire:model="leaveTo" required />
                        <textarea wire:model="leaveReason" rows="3" required placeholder="Reason for leave..." class="w-full rounded-xl border border-[var(--surface-border)] p-3 text-xs"></textarea>
                        <x-ui.button type="submit" size="lg" class="w-full">Submit Leave Request</x-ui.button>
                    </form>
                </x-ui.card>
                <x-ui.card title="Recent Attendance &amp; Leave History" class="lg:col-span-7 space-y-4">
                    <div class="grid grid-cols-5 gap-2 text-center text-xs">
                        @foreach ($attendance->take(15) as $att)
                            <div class="rounded-xl border border-[var(--surface-border)] p-2">
                                <p class="text-[10px] text-[var(--text-muted)]">{{ $att->register?->date?->format('d M') }}</p>
                                <p class="mt-0.5 font-bold {{ $att->status->value === 'absent' ? 'text-red-600' : 'text-emerald-600' }}">{{ $att->status->shortCode() }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="space-y-2 text-xs">
                        @foreach ($leaves as $lr)
                            <div class="flex justify-between rounded-xl border border-[var(--surface-border)] p-3">
                                <span>{{ $lr->from_date->format('d M') }} &ndash; {{ $lr->to_date->format('d M') }}: {{ $lr->reason }}</span>
                                <x-ui.badge :variant="$lr->status === 'approved' ? 'success' : ($lr->status === 'rejected' ? 'danger' : 'warning')">{{ ucfirst($lr->status) }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        @elseif ($tab === 'results')
            <x-ui.card title="Published Exam Results">
                @forelse ($results as $res)
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4 text-xs">
                        <div>
                            <p class="text-sm font-bold">{{ $res->exam?->name }}</p>
                            <p class="text-[var(--text-muted)]">Score: {{ $res->total_obtained }} / {{ $res->total_max }} ({{ $res->percentage }}%) &bull; Grade {{ $res->overall_grade }} &bull; Rank #{{ $res->class_rank }}</p>
                        </div>
                        <a href="{{ route('public.results.pdf', ['result' => $res->id]) }}" class="btn-brand min-h-[44px] inline-flex items-center rounded-xl px-4 text-xs font-semibold">Download Report Card PDF</a>
                    </div>
                @empty
                    <x-ui.empty-state title="No published results yet" />
                @endforelse
            </x-ui.card>
        @elseif ($tab === 'academics')
            <div class="grid gap-6 lg:grid-cols-2">
                <x-ui.card title="Homework Assignments">
                    <div class="space-y-3 text-xs">
                        @forelse ($homework as $hw)
                            <div class="rounded-xl border border-[var(--surface-border)] p-3.5">
                                <div class="flex justify-between font-bold">
                                    <span>{{ $hw->title }} ({{ $hw->subject?->name }})</span>
                                    <span class="text-amber-600">Due {{ $hw->due_date->format('d M') }}</span>
                                </div>
                                @if ($hw->description) <p class="mt-1 text-[var(--text-muted)]">{{ $hw->description }}</p> @endif
                            </div>
                        @empty
                            <x-ui.empty-state title="No homework assigned" />
                        @endforelse
                    </div>
                </x-ui.card>
                <x-ui.card title="Weekly Class Timetable">
                    @php $days = [1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat']; @endphp
                    <div class="space-y-2 text-xs">
                        @forelse ($timetable as $slot)
                            <div class="flex justify-between rounded-xl border border-[var(--surface-border)] px-3.5 py-2.5">
                                <span><strong>{{ $days[$slot->day_of_week] ?? $slot->day_of_week }}</strong> &bull; P{{ $slot->period_no }} ({{ substr($slot->start_time, 0, 5) }})</span>
                                <span class="font-semibold">{{ $slot->subject?->name }}</span>
                            </div>
                        @empty
                            <x-ui.empty-state title="Timetable not published yet" />
                        @endforelse
                    </div>
                </x-ui.card>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                <x-ui.card title="School Notices">
                    <div class="space-y-3 text-xs">
                        @foreach ($notices as $n)
                            <div class="rounded-xl border border-[var(--surface-border)] p-3.5">
                                <p class="font-bold text-sm">{{ $n->title }}</p>
                                <p class="mt-1 text-[var(--text-muted)]">{{ $n->body }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
                <x-ui.card title="Feedback &amp; Helpdesk Tickets">
                    <form wire:submit="submitTicket" class="mb-4 space-y-2.5">
                        <select wire:model="ticketCategory" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
                            <option value="academics">Academics</option>
                            <option value="fees">Fees</option>
                            <option value="transport">Transport</option>
                            <option value="complaint">Complaint</option>
                        </select>
                        <x-ui.input label="Subject" name="ticketSubject" wire:model="ticketSubject" required />
                        <textarea wire:model="ticketMessage" rows="2" required placeholder="Describe your query..." class="w-full rounded-xl border border-[var(--surface-border)] p-2.5 text-xs"></textarea>
                        <x-ui.button type="submit" size="sm" class="w-full">Submit Ticket</x-ui.button>
                    </form>
                    <div class="space-y-2 text-xs">
                        @foreach ($tickets as $tk)
                            <div class="flex justify-between rounded-xl border border-[var(--surface-border)] p-3">
                                <span><strong>{{ $tk->subject }}</strong></span>
                                <x-ui.badge variant="primary">{{ ucfirst($tk->status) }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        @endif
    @elseif (! $isTeacher)
        <x-ui.card title="Portal Account Active">
            <p class="text-sm text-[var(--text-muted)]">Welcome, {{ $user->name }}. No active student link found on this account yet. Contact your school office if your child profile is missing.</p>
        </x-ui.card>
    @endif
</div>

