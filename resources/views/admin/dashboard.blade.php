<x-layouts.admin title="Dashboard">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[var(--text-primary)]">{{ __('Dashboard') }} &mdash; {{ $school?->name }}</h1>
                <p class="text-sm text-[var(--text-muted)]">Academic Session {{ $school?->academic_year_label }} &bull; Active Students: <strong>{{ number_format($activeStudents) }}</strong></p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('attendance.mark')
                    <a href="{{ route('admin.attendance') }}" class="btn-brand rounded-xl px-4 py-2.5 text-xs font-semibold">Mark Attendance</a>
                @endcan
                @can('fees.collect')
                    <a href="{{ route('admin.fees') }}" class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">Collect Fees</a>
                @endcan
                @can('settings.manage')
                    <a href="{{ route('admin.settings') }}" class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2.5 text-xs font-semibold text-[var(--text-primary)] hover:bg-[var(--surface-muted)]">{{ __('Settings') }}</a>
                @endcan
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.kpi label="Today's Attendance" :value="$todayAttPct" :hint="$activeStudents.' active students enrolled'" variant="primary" />
            <x-ui.kpi label="Fees Collected (Month)" :value="'₹'.number_format($monthFees, 0)" :hint="'Pending dues: ₹'.number_format($pendingDues, 0)" variant="success" />
            <x-ui.kpi label="Open Admissions" :value="(string) $openAdmissions" hint="Active applications in Kanban" variant="accent" />
            <x-ui.kpi label="WhatsApp Sent (Month)" :value="(string) $whatsappCount" :hint="'Driver: '.strtoupper($school?->whatsapp_driver ?? 'LOG')" variant="primary" />
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Attendance & Collection Overview" subtitle="Live campus automation telemetry (ApexCharts)." class="lg:col-span-7">
                <div id="phase1-overview-chart" class="h-64 w-full"></div>
            </x-ui.card>

            <x-ui.card title="Recent Security & Audit Activity" class="lg:col-span-5">
                @if ($recentAudits->isEmpty())
                    <x-ui.empty-state title="No school activity yet" description="Configuration changes, fee receipts, marks, and logins appear here." />
                @else
                    <div class="space-y-2.5">
                        @foreach ($recentAudits as $log)
                            <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 py-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-[var(--text-primary)]">{{ $log->event }}</span>
                                    <span class="text-[11px] text-[var(--text-muted)]">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-[var(--text-muted)]">
                                    {{ $log->actor?->name ?? 'System' }}
                                    @if ($log->impersonator) (via {{ $log->impersonator->name }}) @endif
                                    &bull; {{ $log->ip_address ?? 'cli' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                function renderPhase1Chart() {
                    const el = document.querySelector('#phase1-overview-chart');
                    if (!el || !window.ApexCharts || el.dataset.rendered) return;
                    el.dataset.rendered = '1';
                    const primary = getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#0B7C8F';
                    new window.ApexCharts(el, {
                        chart: { type: 'area', height: 250, toolbar: { show: false }, fontFamily: 'inherit' },
                        series: [
                            { name: 'Attendance %', data: [94, 95, 93, 96, 95, 97] },
                        ],
                        colors: [primary],
                        stroke: { curve: 'smooth', width: 2.5 },
                        fill: { type: 'gradient', gradient: { opacityFrom: 0.3, opacityTo: 0.02 } },
                        xaxis: { categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] },
                        yaxis: { min: 80, max: 100 },
                        dataLabels: { enabled: false },
                    }).render();
                }
                document.addEventListener('DOMContentLoaded', renderPhase1Chart);
                window.addEventListener('apexcharts-ready', renderPhase1Chart);
            })();
        </script>
    @endpush
</x-layouts.admin>
