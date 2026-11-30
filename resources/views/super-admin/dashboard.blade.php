<x-layouts.super-admin title="Platform Overview">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[var(--text-primary)]">Codevexa Platform Overview</h1>
                <p class="text-sm text-[var(--text-muted)]">Multi-school SaaS health, plan quotas, and tenant governance.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('super-admin.schools') }}" class="btn-brand rounded-xl px-4 py-2.5 text-xs font-semibold">Manage Schools</a>
                <a href="{{ route('super-admin.plans') }}" class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2.5 text-xs font-semibold text-[var(--text-primary)]">Plans &amp; Modules</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.kpi label="Total Schools" :value="$schoolsCount" hint="{{ $activeSchoolsCount }} active" variant="primary" />
            <x-ui.kpi label="Suspended Schools" :value="$suspendedSchoolsCount" variant="danger" />
            <x-ui.kpi label="School Accounts" :value="$totalUsersCount" hint="Across all tenants" variant="success" />
            <x-ui.kpi label="Active Plans" :value="$plansCount" variant="accent" />
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Recently Provisioned Schools" class="lg:col-span-7">
                @if ($recentSchools->isEmpty())
                    <x-ui.empty-state title="No schools yet" description="Provision your first school or spin up the Green Valley demo school.">
                        <x-slot:action>
                            <a href="{{ route('super-admin.schools') }}" class="btn-brand rounded-xl px-4 py-2 text-xs font-semibold">Open Schools Manager</a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <div class="divide-y divide-[var(--surface-border)]">
                        @foreach ($recentSchools as $school)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-xl text-xs font-bold text-white" style="background: {{ $school->primary_color }};">
                                        {{ $school->initials() }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-[var(--text-primary)]">{{ $school->name }}</p>
                                        <p class="text-xs text-[var(--text-muted)]">{{ $school->slug }}.{{ config('schoolos.base_domain') }} &bull; {{ $school->plan?->name ?? 'Custom' }}</p>
                                    </div>
                                </div>
                                <x-ui.badge :variant="$school->status->badgeVariant()">{{ $school->status->label() }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Platform Audit Stream" class="lg:col-span-5">
                @if ($recentAudits->isEmpty())
                    <p class="text-xs text-[var(--text-muted)]">No audit events recorded yet.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($recentAudits as $log)
                            <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 py-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[var(--text-primary)]">{{ $log->event }}</span>
                                    <span class="text-[11px] text-[var(--text-muted)]">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-[var(--text-muted)]">
                                    Actor: {{ $log->actor?->name ?? 'System' }}
                                    @if ($log->school) &bull; {{ $log->school->name }} @endif
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.super-admin>

