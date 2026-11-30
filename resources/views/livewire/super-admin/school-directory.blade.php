<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Schools Directory</h1>
            <p class="text-sm text-[var(--text-muted)]">Provision multi-tenant schools, toggle modules, suspend/restore, or audit-impersonate.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <x-ui.button variant="secondary" wire:click="provisionDemoSchool">
                + One-Click Demo School
            </x-ui.button>
            <x-ui.button wire:click="$set('showCreateModal', true)">
                + Provision School
            </x-ui.button>
        </div>
    </div>

    <x-ui.card>
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search school name, slug, domain, city..." class="min-h-[44px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-sm text-[var(--text-primary)] sm:col-span-2">
            <select wire:model.live="statusFilter" class="min-h-[44px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-sm text-[var(--text-primary)]">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wider text-[var(--text-muted)]">
                    <tr>
                        <th class="py-3 pr-4">School</th>
                        <th class="py-3 pr-4">Domain / Slug</th>
                        <th class="py-3 pr-4">Plan</th>
                        <th class="py-3 pr-4">Users</th>
                        <th class="py-3 pr-4">Status</th>
                        <th class="py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--surface-border)]">
                    @forelse ($schools as $school)
                        <tr>
                            <td class="py-3.5 pr-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl text-xs font-bold text-white" style="background: {{ $school->primary_color }};">
                                        {{ $school->initials() }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-[var(--text-primary)]">
                                            {{ $school->name }}
                                            @if ($school->is_demo)
                                                <x-ui.badge variant="warning" class="ml-1">Demo</x-ui.badge>
                                            @endif
                                        </p>
                                        <p class="text-xs text-[var(--text-muted)]">{{ $school->admission_prefix }} &bull; {{ $school->city ?: 'India' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 pr-4 text-xs text-[var(--text-muted)]">
                                <div>{{ $school->slug }}.{{ config('schoolos.base_domain') }}</div>
                                @if ($school->custom_domain)
                                    <div class="font-medium text-[var(--brand-primary)]">{{ $school->custom_domain }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 pr-4 text-xs font-medium text-[var(--text-primary)]">{{ $school->plan?->name ?? 'Default' }}</td>
                            <td class="py-3.5 pr-4 text-xs text-[var(--text-muted)]">{{ $school->users_count }}</td>
                            <td class="py-3.5 pr-4">
                                <x-ui.badge :variant="$school->status->badgeVariant()">{{ $school->status->label() }}</x-ui.badge>
                            </td>
                            <td class="py-3.5 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <x-ui.button size="sm" variant="secondary" wire:click="openModuleEditor({{ $school->id }})">Modules</x-ui.button>
                                    @if (! $school->isSuspended())
                                        <x-ui.button size="sm" variant="secondary" wire:click="$set('impersonatingSchoolId', {{ $school->id }})">Impersonate</x-ui.button>
                                        @if (! $school->is_demo)
                                            <x-ui.button size="sm" variant="danger" wire:click="confirmSuspend({{ $school->id }})">Suspend</x-ui.button>
                                        @endif
                                    @else
                                        <x-ui.button size="sm" variant="accent" wire:click="restoreSchool({{ $school->id }})">Restore</x-ui.button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-sm text-[var(--text-muted)]">No schools match your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $schools->links() }}</div>
    </x-ui.card>

    <!-- Create School Modal -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="school-card max-h-[90vh] w-full max-w-2xl overflow-y-auto p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-[var(--text-primary)]">Provision New School</h3>
                    <button type="button" wire:click="$set('showCreateModal', false)" class="text-lg text-[var(--text-muted)]">&times;</button>
                </div>

                <form wire:submit="createSchool" class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input label="School Name" name="name" wire:model="name" required />
                    <x-ui.input label="Subdomain Slug" name="slug" wire:model="slug" required placeholder="sunrise-academy" />
                    <x-ui.input label="Custom Domain (Optional)" name="custom_domain" wire:model="custom_domain" placeholder="erp.sunriseacademy.in" />
                    <x-ui.input label="Admission Prefix" name="admission_prefix" wire:model="admission_prefix" required placeholder="SRA" />
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">SaaS Plan</label>
                        <select wire:model="plan_id" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }} (&#8377;{{ number_format($plan->price_monthly) }}/mo)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.input label="Primary Color" name="primary_color" type="color" wire:model="primary_color" />
                        <x-ui.input label="Accent Color" name="accent_color" type="color" wire:model="accent_color" />
                    </div>
                    <x-ui.input label="City" name="city" wire:model="city" />
                    <x-ui.input label="State" name="state" wire:model="state" />

                    <div class="sm:col-span-2 border-t border-[var(--surface-border)] pt-3">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-[var(--text-muted)]">Initial School Admin Account</p>
                    </div>
                    <x-ui.input label="Admin Full Name" name="admin_name" wire:model="admin_name" required />
                    <x-ui.input label="Admin Email" name="admin_email" type="email" wire:model="admin_email" required />
                    <div class="sm:col-span-2">
                        <x-ui.input label="Initial Password" name="admin_password" type="password" wire:model="admin_password" required />
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                        <x-ui.button variant="secondary" wire:click="$set('showCreateModal', false)">Cancel</x-ui.button>
                        <x-ui.button type="submit">Create &amp; Provision</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Module Toggles Modal -->
    @if ($editingModulesSchoolId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="school-card w-full max-w-lg p-6">
                <h3 class="mb-4 text-base font-bold text-[var(--text-primary)]">Toggle School Modules</h3>
                <div class="grid max-h-80 gap-2 overflow-y-auto sm:grid-cols-2">
                    @foreach ($allModules as $key => $label)
                        <label class="flex items-center gap-2.5 rounded-xl border border-[var(--surface-border)] p-3 text-xs">
                            <input type="checkbox" wire:model="moduleToggles.{{ $key }}" class="rounded">
                            <span class="font-medium text-[var(--text-primary)]">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <x-ui.button variant="secondary" wire:click="$set('editingModulesSchoolId', null)">Close</x-ui.button>
                    <x-ui.button wire:click="saveModules">Save Toggles</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    <!-- Suspend Modal -->
    @if ($suspendingSchoolId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="school-card w-full max-w-md p-6">
                <h3 class="text-base font-bold text-[var(--text-primary)]">Suspend School</h3>
                <p class="mt-1 text-xs text-[var(--text-muted)]">Public website and logins for this school will be blocked immediately while preserving data.</p>
                <form wire:submit="suspendSchool" class="mt-4 space-y-4">
                    <x-ui.input label="Suspension Reason" name="suspensionReason" wire:model="suspensionReason" required placeholder="Subscription overdue..." />
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" wire:click="$set('suspendingSchoolId', null)">Cancel</x-ui.button>
                        <x-ui.button type="submit" variant="danger">Confirm Suspend</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Impersonation Reason Modal -->
    @if ($impersonatingSchoolId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="school-card w-full max-w-md p-6">
                <h3 class="text-base font-bold text-[var(--text-primary)]">Audited Impersonation</h3>
                <p class="mt-1 text-xs text-[var(--text-muted)]">Enter a mandatory support reason. All actions taken during impersonation are recorded in the audit log.</p>
                <form method="POST" action="{{ route('super-admin.impersonate.start', ['school' => $impersonatingSchoolId]) }}" class="mt-4 space-y-4">
                    @csrf
                    <x-ui.input label="Support / Audit Reason" name="reason" required minlength="5" placeholder="Investigating fee configuration issue" />
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" wire:click="$set('impersonatingSchoolId', null)">Cancel</x-ui.button>
                        <x-ui.button type="submit" variant="accent">Start Impersonation</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

