<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Fee Management &amp; Collections</h1>
            <p class="text-sm text-[var(--text-muted)]">Class fee structures, bulk invoicing, Razorpay payment links, automated receipts &amp; accountant ledger.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button variant="secondary" wire:click="exportDefaultersCsv">Defaulters CSV</x-ui.button>
            <x-ui.button variant="secondary" wire:click="exportDaybookPdf">Day-Book PDF</x-ui.button>
            @can('fees.collect')
                <x-ui.button variant="accent" wire:click="sendDueReminders">Send Fee Reminders</x-ui.button>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.kpi label="Today's Collection" :value="'₹'.number_format($daybookTotal, 2)" variant="success" />
        <x-ui.kpi label="This Month Collected" :value="'₹'.number_format($monthTotal, 2)" variant="primary" />
        <x-ui.kpi label="Total Outstanding Dues" :value="'₹'.number_format($outstandingTotal, 2)" variant="danger" />
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['collect' => 'Invoices & Collect', 'receipts' => 'Receipts & Refunds', 'structures' => 'Fee Heads & Structures'] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if ($tab === 'collect')
        <x-ui.card>
            <div class="mb-4 flex flex-wrap gap-3">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search invoice no, student name or adm no..." class="min-h-[42px] flex-1 min-w-[220px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] px-3.5 text-sm">
                <select wire:model.live="statusFilter" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-xs">
                    <option value="open">Pending / Partial / Overdue</option>
                    <option value="paid">Paid</option>
                    <option value="all">All Invoices</option>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr>
                            <th class="py-2.5 pr-4">Invoice</th>
                            <th class="py-2.5 pr-4">Student</th>
                            <th class="py-2.5 pr-4">Period</th>
                            <th class="py-2.5 pr-4">Net / Paid / Due</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @forelse ($invoices as $inv)
                            <tr>
                                <td class="py-3 pr-4 font-bold text-[var(--brand-primary)]">{{ $inv->invoice_no }}</td>
                                <td class="py-3 pr-4 font-semibold">{{ $inv->student?->full_name }} <span class="text-[var(--text-muted)]">({{ $inv->student?->admission_no }})</span></td>
                                <td class="py-3 pr-4">{{ $inv->billing_period }}<span class="block text-[10px] text-[var(--text-muted)]">Due: {{ $inv->due_date->format('d M Y') }}</span></td>
                                <td class="py-3 pr-4">
                                    &#8377;{{ number_format($inv->net_amount, 2) }}
                                    <span class="block text-[11px] text-emerald-600">Paid: &#8377;{{ number_format($inv->paid_amount, 2) }}</span>
                                    <span class="block text-[11px] font-bold text-red-600">Due: &#8377;{{ number_format($inv->balanceDue(), 2) }}</span>
                                </td>
                                <td class="py-3 pr-4"><x-ui.badge :variant="$inv->status->badgeVariant()">{{ $inv->status->label() }}</x-ui.badge></td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex gap-1.5">
                                        @if ($inv->payment_link_token)
                                            <a href="{{ route('public.pay.checkout', ['token' => $inv->payment_link_token]) }}" target="_blank" class="rounded-lg border border-[var(--surface-border)] px-2.5 py-1.5 text-xs font-semibold hover:bg-[var(--surface-muted)]">Pay Link</a>
                                        @endif
                                        @if ($inv->balanceDue() > 0 && auth()->user()?->can('fees.collect'))
                                            <x-ui.button size="sm" wire:click="openCollect({{ $inv->id }})">Collect</x-ui.button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-[var(--text-muted)]">No invoices found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $invoices->links() }}</div>
        </x-ui.card>
    @elseif ($tab === 'receipts')
        <x-ui.card title="Day-Book &amp; Payment Receipts">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr><th class="py-2 pr-4">Receipt No</th><th class="py-2 pr-4">Student</th><th class="py-2 pr-4">Mode</th><th class="py-2 pr-4">Amount</th><th class="py-2 pr-4">Date</th><th class="py-2 text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @foreach ($payments as $p)
                            <tr>
                                <td class="py-2.5 pr-4 font-bold text-[var(--brand-primary)]">{{ $p->receipt_no }}</td>
                                <td class="py-2.5 pr-4">{{ $p->student?->full_name }}</td>
                                <td class="py-2.5 pr-4 uppercase">{{ $p->payment_mode }} <x-ui.badge :variant="$p->status === 'refunded' ? 'danger' : 'success'">{{ ucfirst($p->status) }}</x-ui.badge></td>
                                <td class="py-2.5 pr-4 font-semibold">&#8377;{{ number_format($p->amount, 2) }}</td>
                                <td class="py-2.5 pr-4">{{ $p->paid_at->format('d M Y H:i') }}</td>
                                <td class="py-2.5 text-right">
                                    <div class="inline-flex gap-1.5">
                                        @if (isset($receiptLinks[$p->id]))
                                            <a href="{{ $receiptLinks[$p->id] }}" target="_blank" class="rounded-lg border border-[var(--surface-border)] px-2.5 py-1.5 font-semibold text-[var(--brand-primary)]">PDF Receipt</a>
                                        @endif
                                        @if ($p->status === 'captured' && auth()->user()?->can('fees.refund'))
                                            <x-ui.button size="sm" variant="danger" wire:click="openRefund({{ $p->id }})">Refund</x-ui.button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Fee Heads &amp; Discounts" class="lg:col-span-4 space-y-6">
                <form wire:submit="createHead" class="space-y-3">
                    <x-ui.input label="Fee Head Name" name="headName" wire:model="headName" required placeholder="Tuition Fee" />
                    <select wire:model="headType" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        <option value="tuition">Tuition</option>
                        <option value="transport">Transport</option>
                        <option value="exam">Exam Fee</option>
                        <option value="one_time">One-Time Admission</option>
                    </select>
                    <x-ui.button type="submit" size="sm" class="w-full">Create Fee Head</x-ui.button>
                </form>

                <div class="border-t border-[var(--surface-border)] pt-4">
                    <p class="mb-2 text-xs font-bold uppercase text-[var(--text-muted)]">Discounts / Scholarships</p>
                    <form wire:submit="createDiscount" class="space-y-2.5">
                        <x-ui.input label="Discount Name" name="discName" wire:model="discName" required placeholder="Sibling Concession" />
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model="discType" class="min-h-[40px] rounded-xl border border-[var(--surface-border)] px-2 text-xs">
                                <option value="percent">Percent (%)</option>
                                <option value="amount">Fixed (INR)</option>
                            </select>
                            <x-ui.input name="discValue" type="number" step="0.01" wire:model="discValue" required />
                        </div>
                        <x-ui.button type="submit" size="sm" variant="secondary" class="w-full">Add Discount</x-ui.button>
                    </form>
                </div>
            </x-ui.card>

            <x-ui.card title="Class Fee Matrix &amp; Bulk Invoice Generator" class="lg:col-span-8 space-y-6">
                <form wire:submit="saveStructure" class="grid gap-3 sm:grid-cols-4 items-end">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Class</label>
                        <select wire:model="structClassId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2 text-xs">
                            @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Fee Head</label>
                        <select wire:model="structHeadId" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2 text-xs">
                            @foreach ($heads as $h) <option value="{{ $h->id }}">{{ $h->name }}</option> @endforeach
                        </select>
                    </div>
                    <x-ui.input label="Amount (INR)" name="structAmount" type="number" wire:model="structAmount" required />
                    <x-ui.button type="submit" size="sm">Save Amount</x-ui.button>
                </form>

                <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-4">
                    <p class="mb-3 text-xs font-bold uppercase text-[var(--brand-primary)]">Bulk Generate Class Invoices</p>
                    <form wire:submit="generateClassInvoices" class="grid gap-3 sm:grid-cols-4 items-end">
                        <select wire:model="genClassId" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-2 text-xs">
                            @foreach ($classes as $cls) <option value="{{ $cls->id }}">{{ $cls->displayName() }}</option> @endforeach
                        </select>
                        <x-ui.input label="Period" name="genPeriod" wire:model="genPeriod" required />
                        <x-ui.input label="Due Date" name="genDueDate" type="date" wire:model="genDueDate" required />
                        <x-ui.button type="submit" size="sm">Generate</x-ui.button>
                    </form>
                </div>

                <div class="space-y-1.5 text-xs">
                    @foreach ($structures as $st)
                        <div class="flex justify-between rounded-lg border border-[var(--surface-border)] px-3 py-2">
                            <span><strong>{{ $st->schoolClass?->displayName() }}</strong> &bull; {{ $st->feeHead?->name }}</span>
                            <span class="font-bold">&#8377;{{ number_format($st->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @endif

    <x-ui.modal name="collect-modal" title="Collect Fee Payment">
        <form wire:submit="submitPayment" class="space-y-4">
            <x-ui.input label="Amount Paying (INR)" name="payAmount" type="number" step="0.01" wire:model="payAmount" required />
            <div>
                <label class="mb-1 block text-xs font-semibold">Payment Mode</label>
                <select wire:model="payMode" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                    <option value="cash">Cash</option>
                    <option value="upi">UPI / QR</option>
                    <option value="cheque">Cheque</option>
                    <option value="bank_transfer">Bank Transfer</option>
                </select>
            </div>
            <x-ui.input label="Cheque / UPI Ref No (Optional)" name="payReference" wire:model="payReference" />
            <x-ui.button type="submit" class="w-full">Confirm Payment &amp; Issue Receipt</x-ui.button>
        </form>
    </x-ui.modal>

    <x-ui.modal name="refund-modal" title="Issue Payment Refund">
        <form wire:submit="submitRefund" class="space-y-4">
            <x-ui.input label="Refund Amount (INR)" name="refundAmount" type="number" step="0.01" wire:model="refundAmount" required />
            <x-ui.input label="Reason for Refund" name="refundReason" wire:model="refundReason" required />
            <x-ui.button type="submit" variant="danger" class="w-full">Process Refund</x-ui.button>
        </form>
    </x-ui.modal>
</div>

