<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Students &amp; Guardians Directory</h1>
            <p class="text-sm text-[var(--text-muted)]">Manage enrolled students, encrypted guardian contacts, Excel bulk import, promotions &amp; DPDP compliance.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('students.import')
                <x-ui.button variant="secondary" x-on:click="$dispatch('open-modal', 'import-modal')">Excel / CSV Import</x-ui.button>
            @endcan
            @can('students.manage')
                <x-ui.button variant="secondary" x-on:click="$dispatch('open-modal', 'promote-modal')">Promote Class</x-ui.button>
                <x-ui.button wire:click="openCreate">+ Add Student</x-ui.button>
            @endcan
        </div>
    </div>

    <x-ui.card>
        <div class="mb-4 flex flex-wrap gap-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or admission no..." class="min-h-[42px] flex-1 min-w-[220px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-sm">
            <select wire:model.live="filterClassId" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
                <option value="">All Classes</option>
                @foreach ($classes as $cls)
                    <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
                <option value="active">Active</option>
                <option value="transferred">Transferred</option>
                <option value="alumni">Alumni</option>
                <option value="all">All Statuses</option>
            </select>
        </div>

        @if ($students->isEmpty())
            <x-ui.empty-state title="No students found" description="Add students individually or bulk import from Excel/CSV." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr>
                            <th class="py-3 pr-4">Adm No</th>
                            <th class="py-3 pr-4">Student Name</th>
                            <th class="py-3 pr-4">Class</th>
                            <th class="py-3 pr-4">Primary Guardian</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @foreach ($students as $student)
                            @php $primary = $student->primaryGuardian(); @endphp
                            <tr>
                                <td class="py-3 pr-4 font-bold text-[var(--brand-primary)]">{{ $student->admission_no }}</td>
                                <td class="py-3 pr-4 font-semibold text-[var(--text-primary)]">
                                    {{ $student->full_name }}
                                    @if ($student->roll_no) <span class="text-[var(--text-muted)]">(Roll {{ $student->roll_no }})</span> @endif
                                </td>
                                <td class="py-3 pr-4">{{ $student->schoolClass?->displayName() ?? '-' }}</td>
                                <td class="py-3 pr-4">
                                    {{ $primary?->name ?? '-' }}
                                    @if ($primary?->phone)
                                        <span class="block text-[11px] text-[var(--text-muted)]">{{ $primary->phone }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4">
                                    <x-ui.badge :variant="$student->status === 'active' ? 'success' : 'neutral'">{{ ucfirst($student->status) }}</x-ui.badge>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex flex-wrap gap-1.5">
                                        @can('students.manage')
                                            <x-ui.button size="sm" variant="secondary" wire:click="editStudent({{ $student->id }})">Edit</x-ui.button>
                                        @endcan
                                        @can('students.export_dpdp')
                                            <x-ui.button size="sm" variant="ghost" wire:click="exportDpdp({{ $student->id }})">DPDP Export</x-ui.button>
                                            @if ($student->status !== 'erased')
                                                <x-ui.button size="sm" variant="danger" wire:click="eraseDpdp({{ $student->id }})" wire:confirm="Anonymize student & guardian PII under DPDP Act?">Erase PII</x-ui.button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $students->links() }}</div>
        @endif
    </x-ui.card>

    <x-ui.modal name="student-form" :title="$editingId ? 'Edit Student Profile' : 'Enroll New Student'" maxWidth="max-w-2xl">
        <form wire:submit="saveStudent" class="grid gap-4 sm:grid-cols-2">
            <x-ui.input label="Student Full Name" name="full_name" wire:model="full_name" required />
            <x-ui.input label="Roll Number" name="roll_no" type="number" wire:model="roll_no" />
            <x-ui.input label="Date of Birth" name="dob" type="date" wire:model="dob" />
            <div>
                <label class="mb-1.5 block text-xs font-semibold">Gender</label>
                <select wire:model="gender" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold">Class</label>
                <select wire:model="school_class_id" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold">Academic Year</label>
                <select wire:model="academic_year_id" required class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    @foreach ($years as $yr)
                        <option value="{{ $yr->id }}">{{ $yr->label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.input label="Blood Group" name="blood_group" wire:model="blood_group" placeholder="O+" />
            <x-ui.input label="Guardian Name" name="guardian_name" wire:model="guardian_name" required />
            <x-ui.input label="Guardian Phone (WhatsApp)" name="guardian_phone" wire:model="guardian_phone" required placeholder="+9198XXXXXXXX" />
            <div>
                <label class="mb-1.5 block text-xs font-semibold">Relation</label>
                <select wire:model="guardian_relation" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    <option value="father">Father</option>
                    <option value="mother">Mother</option>
                    <option value="guardian">Guardian</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex justify-end gap-2">
                <x-ui.button type="submit">Save Student</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="import-modal" title="Bulk Import Students (Excel / CSV)">
        <div class="space-y-4 text-xs">
            <p class="text-[var(--text-muted)]">Upload a `.csv` or `.xlsx` sheet matching our template. Duplicate admission numbers are skipped cleanly.</p>
            <x-ui.button type="button" size="sm" variant="secondary" wire:click="downloadSampleCsv">Download Sample CSV Template</x-ui.button>

            <form wire:submit="runImport" class="space-y-3">
                <input type="file" wire:model="importFile" accept=".csv,.xlsx,.xls" class="block w-full text-xs">
                @error('importFile') <p class="text-red-600">{{ $message }}</p> @enderror
                <x-ui.button type="submit">Run Import</x-ui.button>
            </form>

            @if ($importReport)
                <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-3.5 space-y-2">
                    <p><strong>Imported:</strong> {{ $importReport['imported'] }} &bull; <strong>Skipped:</strong> {{ $importReport['skipped'] }}</p>
                    @if ($importReport['errors'] !== [])
                        <ul class="list-disc pl-4 text-red-600">
                            @foreach (array_slice($importReport['errors'], 0, 8) as $err)
                                <li>Row {{ $err['row'] }}: {{ $err['message'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>
    </x-ui.modal>

    <x-ui.modal name="promote-modal" title="Promote Students to Next Class">
        <form wire:submit="promoteClass" class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-semibold">From Class</label>
                <select wire:model="promoteFromClassId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    <option value="">Select class...</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Promote To Class</label>
                <select wire:model="promoteToClassId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    <option value="">Select target class...</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Target Academic Year</label>
                <select wire:model="promoteToYearId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    @foreach ($years as $yr)
                        <option value="{{ $yr->id }}">{{ $yr->label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" class="w-full">Run Batch Promotion</x-ui.button>
        </form>
    </x-ui.modal>
</div>

