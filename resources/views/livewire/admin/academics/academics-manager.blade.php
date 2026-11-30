<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Academics, Timetable &amp; Homework</h1>
            <p class="text-sm text-[var(--text-muted)]">Configure sessions, classes/sections, subject teachers, timetable slots &amp; daily homework.</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['classes' => 'Classes & Sections', 'subjects' => 'Subjects & Allocation', 'timetable' => 'Timetable Builder', 'homework' => 'Homework / Assignments', 'years' => 'Academic Years'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $key ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'classes')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Create Class / Section" class="lg:col-span-4">
                <form wire:submit="createClass" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Academic Year</label>
                        <select wire:model="classYearId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($years as $yr) <option value="{{ $yr->id }}">{{ $yr->label }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Class Name (e.g. Class 5)" name="className" wire:model="className" required />
                    <x-ui.input label="Section (e.g. A)" name="section" wire:model="section" required />
                    <x-ui.input label="Room No" name="roomNo" wire:model="roomNo" />
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Class Teacher</label>
                        <select wire:model="classTeacherId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="">Unassigned</option>
                            @foreach ($teachers as $t) <option value="{{ $t->id }}">{{ $t->name }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.button type="submit" class="w-full">Add Class</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Active Classes" class="lg:col-span-8">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($classes as $cls)
                        <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-bold text-[var(--text-primary)]">{{ $cls->displayName() }}</p>
                                <x-ui.badge variant="primary">{{ $cls->students_count }} students</x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-[var(--text-muted)]">Teacher: {{ $cls->classTeacher?->name ?? 'Unassigned' }} &bull; Room: {{ $cls->room_no ?: '-' }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'subjects')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add Subject" class="lg:col-span-4">
                <form wire:submit="createSubject" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Class</label>
                        <select wire:model="subjectClassId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Subject Name" name="subjectName" wire:model="subjectName" required placeholder="Mathematics" />
                    <x-ui.input label="Subject Code" name="subjectCode" wire:model="subjectCode" placeholder="MATH-05" />
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Type</label>
                        <select wire:model="subjectType" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="core">Core</option>
                            <option value="language">Language</option>
                            <option value="elective">Elective</option>
                            <option value="co_scholastic">Co-Scholastic</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Teacher</label>
                        <select wire:model="subjectTeacherId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="">Unassigned</option>
                            @foreach ($teachers as $t) <option value="{{ $t->id }}">{{ $t->name }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.button type="submit" class="w-full">Save Subject</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Subject Allocations" class="lg:col-span-8">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                        <thead class="font-semibold uppercase text-[var(--text-muted)]">
                            <tr><th class="py-2 pr-4">Class</th><th class="py-2 pr-4">Subject</th><th class="py-2 pr-4">Type</th><th class="py-2">Teacher</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--surface-border)]">
                            @foreach ($subjects as $sub)
                                <tr>
                                    <td class="py-2.5 pr-4 font-semibold">{{ $sub->schoolClass?->displayName() }}</td>
                                    <td class="py-2.5 pr-4">{{ $sub->name }} @if ($sub->code) ({{ $sub->code }}) @endif</td>
                                    <td class="py-2.5 pr-4"><x-ui.badge variant="neutral">{{ ucfirst($sub->type) }}</x-ui.badge></td>
                                    <td class="py-2.5">{{ $sub->teacher?->name ?? 'Unassigned' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'timetable')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add Timetable Slot" class="lg:col-span-4">
                <form wire:submit="createTimetableSlot" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Class</label>
                        <select wire:model.live="ttClassId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Subject</label>
                        <select wire:model="ttSubjectId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="">Select subject...</option>
                            @foreach ($subjects->where('school_class_id', $ttClassId) as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Day</label>
                        <select wire:model="ttDay" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday'] as $d => $dn)
                                <option value="{{ $d }}">{{ $dn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Period #" name="ttPeriod" type="number" wire:model="ttPeriod" />
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.input label="Start" name="ttStart" type="time" wire:model="ttStart" />
                        <x-ui.input label="End" name="ttEnd" type="time" wire:model="ttEnd" />
                    </div>
                    <x-ui.button type="submit" class="w-full">Add Period</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Class Timetable" class="lg:col-span-8">
                <div class="space-y-2.5 text-xs">
                    @php $days = [1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat']; @endphp
                    @forelse ($timetableSlots as $slot)
                        <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] px-4 py-2.5">
                            <span><strong>{{ $days[$slot->day_of_week] ?? 'Day '.$slot->day_of_week }}</strong> &bull; Period {{ $slot->period_no }} ({{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }})</span>
                            <span class="font-semibold text-[var(--brand-primary)]">{{ $slot->subject?->name }}</span>
                        </div>
                    @empty
                        <x-ui.empty-state title="No timetable periods set for this class" />
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'homework')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Assign Class Homework" class="lg:col-span-4">
                <form wire:submit="postHomework" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Class</label>
                        <select wire:model.live="hwClassId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Subject</label>
                        <select wire:model="hwSubjectId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="">Select subject...</option>
                            @foreach ($subjects->where('school_class_id', $hwClassId) as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Homework Title" name="hwTitle" wire:model="hwTitle" required />
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Instructions</label>
                        <textarea wire:model="hwDesc" rows="3" class="w-full rounded-xl border border-[var(--surface-border)] px-3 py-2 text-xs"></textarea>
                    </div>
                    <x-ui.input label="Due Date" name="hwDue" type="date" wire:model="hwDue" required />
                    <x-ui.button type="submit" class="w-full">Publish Homework</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Recent Homework Assignments" class="lg:col-span-8">
                <div class="space-y-3">
                    @foreach ($homeworks as $hw)
                        <div class="rounded-xl border border-[var(--surface-border)] p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-bold text-[var(--text-primary)]">{{ $hw->title }}</p>
                                <x-ui.badge variant="warning">Due {{ $hw->due_date->format('d M Y') }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $hw->schoolClass?->displayName() }} &bull; {{ $hw->subject?->name }} &bull; By {{ $hw->assignedBy?->name }}</p>
                            @if ($hw->description) <p class="mt-1.5 text-xs">{{ $hw->description }}</p> @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Create Academic Year" class="lg:col-span-4">
                <form wire:submit="createYear" class="space-y-3">
                    <x-ui.input label="Session Label (e.g. 2026-27)" name="yearLabel" wire:model="yearLabel" required />
                    <x-ui.input label="Start Date" name="yearStart" type="date" wire:model="yearStart" required />
                    <x-ui.input label="End Date" name="yearEnd" type="date" wire:model="yearEnd" required />
                    <x-ui.button type="submit" class="w-full">Create Session</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Academic Sessions" class="lg:col-span-8">
                <div class="space-y-3">
                    @foreach ($years as $yr)
                        <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-4">
                            <div>
                                <p class="text-sm font-bold">{{ $yr->label }} @if ($yr->is_current) <x-ui.badge variant="success">Current</x-ui.badge> @endif</p>
                                <p class="text-xs text-[var(--text-muted)]">{{ $yr->start_date->format('d M Y') }} &ndash; {{ $yr->end_date->format('d M Y') }}</p>
                            </div>
                            @if (! $yr->is_current)
                                <x-ui.button size="sm" variant="secondary" wire:click="setCurrentYear({{ $yr->id }})">Set Current</x-ui.button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif
</div>

