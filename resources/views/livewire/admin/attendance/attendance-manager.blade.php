<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Attendance &amp; Absence Alerts</h1>
            <p class="text-sm text-[var(--text-muted)]">Mobile-first 1-tap attendance marking, lock enforcement &amp; cut-off WhatsApp alerts (Cut-off: {{ $school->attendance_cutoff_time }}).</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['daily' => 'Daily Class Register', 'reports' => 'Monthly Report & Low %', 'leaves' => 'Parent Leave Requests', 'staff' => 'Staff Attendance'] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if ($tab === 'daily')
        <x-ui.card>
            <div class="mb-5 grid gap-3 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold">Class</label>
                    <select wire:model.live="classId" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.input label="Date" name="date" type="date" wire:model.live="date" />
                <div>
                    <label class="mb-1 block text-xs font-semibold">Session</label>
                    <select wire:model.live="session" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        <option value="morning">Morning</option>
                        <option value="afternoon">Afternoon</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    @if ($isLocked)
                        <x-ui.badge variant="danger" class="py-2">Register Locked</x-ui.badge>
                    @else
                        <x-ui.button type="button" variant="secondary" wire:click="lockCurrentRegister">Lock Register</x-ui.button>
                    @endif
                    <x-ui.button type="button" variant="accent" wire:click="triggerAbsenceAlerts">Send Alerts</x-ui.button>
                </div>
            </div>

            @if ($students->isEmpty())
                <x-ui.empty-state title="No active students in selected class" />
            @else
                <div class="space-y-2.5">
                    @foreach ($students as $student)
                        @php $current = $statuses[$student->id] ?? 'present'; @endphp
                        <div class="flex flex-col gap-3 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-[var(--text-primary)]">
                                    {{ $student->roll_no ? '#'.$student->roll_no.' ' : '' }}{{ $student->full_name }}
                                </p>
                                <p class="text-[11px] text-[var(--text-muted)]">{{ $student->admission_no }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach ([
                                    'present' => ['Present', 'bg-emerald-600 text-white'],
                                    'absent' => ['Absent', 'bg-red-600 text-white'],
                                    'late' => ['Late', 'bg-amber-500 text-slate-950'],
                                    'leave' => ['Leave', 'bg-sky-600 text-white'],
                                ] as $code => [$label, $activeClass])
                                    <button
                                        type="button"
                                        wire:click="setStudentStatus({{ $student->id }}, '{{ $code }}')"
                                        class="min-h-[44px] min-w-[68px] rounded-xl px-3 text-xs font-bold transition cursor-pointer {{ $current === $code ? $activeClass : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                                <input type="text" wire:model="notes.{{ $student->id }}" placeholder="Note..." class="min-h-[44px] w-36 rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2.5 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex justify-end">
                    <x-ui.button type="button" size="lg" wire:click="saveRegister">Save Attendance Register</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'reports')
        <x-ui.card title="Monthly Attendance Summary &amp; Low Attendance Warnings (< 75%)">
            <div class="mb-4 flex flex-wrap gap-3">
                <select wire:model.live="classId" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
                    @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                </select>
                <input type="month" wire:model.live="reportMonth" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr><th class="py-2 pr-4">Student</th><th class="py-2 pr-4">Marked Days</th><th class="py-2 pr-4">Present</th><th class="py-2 pr-4">Absent</th><th class="py-2">Rate</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @foreach ($monthlyReport as $row)
                            <tr>
                                <td class="py-2.5 pr-4 font-semibold">{{ $row['student']->full_name }} ({{ $row['student']->admission_no }})</td>
                                <td class="py-2.5 pr-4">{{ $row['total_days'] }}</td>
                                <td class="py-2.5 pr-4 text-emerald-600">{{ $row['present_days'] }}</td>
                                <td class="py-2.5 pr-4 text-red-600">{{ $row['absent_days'] }}</td>
                                <td class="py-2.5">
                                    <x-ui.badge :variant="$row['is_low'] ? 'danger' : 'success'">
                                        {{ $row['percentage'] }}% {{ $row['is_low'] ? '(Low!)' : '' }}
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @elseif ($tab === 'leaves')
        <x-ui.card title="Parent Leave Applications">
            <div class="space-y-3 text-xs">
                @forelse ($leaveRequests as $lr)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                        <div>
                            <p class="text-sm font-bold">{{ $lr->student?->full_name }} ({{ $lr->student?->schoolClass?->displayName() }})</p>
                            <p class="text-[var(--text-muted)]">{{ $lr->from_date->format('d M Y') }} to {{ $lr->to_date->format('d M Y') }}</p>
                            <p class="mt-1">{{ $lr->reason }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :variant="$lr->status === 'approved' ? 'success' : ($lr->status === 'rejected' ? 'danger' : 'warning')">{{ ucfirst($lr->status) }}</x-ui.badge>
                            @if ($lr->status === 'pending')
                                <x-ui.button size="sm" variant="primary" wire:click="decideLeave({{ $lr->id }}, true)">Approve</x-ui.button>
                                <x-ui.button size="sm" variant="danger" wire:click="decideLeave({{ $lr->id }}, false)">Reject</x-ui.button>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state title="No leave requests submitted" />
                @endforelse
            </div>
        </x-ui.card>
    @else
        <x-ui.card title="Daily Staff Attendance ({{ $staffDate }})">
            <div class="mb-4">
                <x-ui.input label="Date" name="staffDate" type="date" wire:model.live="staffDate" wire:change="loadStaffEntries" />
            </div>
            <div class="space-y-2.5">
                @foreach ($staffUsers as $staffUser)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-3.5 text-xs">
                        <div>
                            <p class="text-sm font-bold">{{ $staffUser->name }}</p>
                            <p class="text-[var(--text-muted)]">{{ $staffUser->getRoleNames()->first() ?? 'Staff' }}</p>
                        </div>
                        <select wire:model="staffStatuses.{{ $staffUser->id }}" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3">
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="half_day">Half Day</option>
                            <option value="leave">On Leave</option>
                        </select>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex justify-end">
                <x-ui.button type="button" wire:click="saveStaffAttendance">Save Staff Attendance</x-ui.button>
            </div>
        </x-ui.card>
    @endif
</div>

