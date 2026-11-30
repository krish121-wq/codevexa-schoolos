<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">School Analytics &amp; Reports</h1>
            <p class="text-sm text-[var(--text-muted)]">Real-time visibility across fees, attendance, admissions funnel &amp; WhatsApp delivery.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" wire:model.live="fromDate" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
            <input type="date" wire:model.live="toDate" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
            <x-ui.button size="sm" variant="secondary" wire:click="exportFeesCsv">Export CSV</x-ui.button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.kpi label="Active Students" :value="(string) $totalStudents" variant="primary" />
        <x-ui.kpi label="Fees Collected (Range)" :value="'₹'.number_format($collectedRange, 2)" variant="success" />
        <x-ui.kpi label="Outstanding Fee Dues" :value="'₹'.number_format($pendingDues, 2)" variant="danger" />
        <x-ui.kpi label="Overall Attendance %" :value="$attRate.'%'" variant="accent" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Admissions Conversion Funnel">
            <div class="space-y-3 text-xs">
                @foreach ($funnel as $step)
                    @php $max = max(1, collect($funnel)->max('count')); $width = round(($step['count'] / $max) * 100); @endphp
                    <div>
                        <div class="mb-1 flex justify-between font-semibold">
                            <span>{{ $step['label'] }}</span><span>{{ $step['count'] }}</span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-[var(--surface-muted)]">
                            <div class="h-full rounded-full" style="width: {{ max(4, $width) }}%; background: var(--brand-primary);"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card title="Collection by Mode &amp; WhatsApp Delivery">
            <div class="space-y-4 text-xs">
                <div>
                    <p class="mb-2 font-bold uppercase text-[var(--text-muted)]">Payment Modes</p>
                    <div class="space-y-2">
                        @forelse ($paymentModes as $pm)
                            <div class="flex justify-between rounded-xl border border-[var(--surface-border)] px-3.5 py-2.5">
                                <span class="font-semibold uppercase">{{ $pm->payment_mode }}</span>
                                <span class="font-bold">&#8377;{{ number_format((float) $pm->total, 2) }}</span>
                            </div>
                        @empty
                            <p class="text-[var(--text-muted)]">No payments captured in this period yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="border-t border-[var(--surface-border)] pt-3">
                    <p class="mb-2 font-bold uppercase text-[var(--text-muted)]">WhatsApp Automation Health</p>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-emerald-500/10 p-3"><p class="text-[11px] text-emerald-700">Delivered / Read</p><p class="text-base font-bold">{{ $waCounts['delivered'] }}</p></div>
                        <div class="rounded-xl bg-sky-500/10 p-3"><p class="text-[11px] text-sky-700">Sent</p><p class="text-base font-bold">{{ $waCounts['sent'] }}</p></div>
                        <div class="rounded-xl bg-red-500/10 p-3"><p class="text-[11px] text-red-700">Failed / Opt-Out</p><p class="text-base font-bold">{{ $waCounts['failed'] }}</p></div>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>
</div>

