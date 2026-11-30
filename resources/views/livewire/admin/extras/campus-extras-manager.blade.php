<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--text-primary)]">Campus Services, Certificates &amp; Add-ons</h1>
        <p class="text-sm text-[var(--text-muted)]">Issue QR-verified certificates/ID cards, transport routes, library books, inventory, payroll &amp; helpdesk tickets.</p>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        <button type="button" wire:click="$set('tab', 'certificates')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'certificates' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Certificates &amp; QR IDs</button>
        @if ($school->hasModule('transport'))
            <button type="button" wire:click="$set('tab', 'transport')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'transport' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Transport</button>
        @endif
        @if ($school->hasModule('library'))
            <button type="button" wire:click="$set('tab', 'library')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'library' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Library</button>
        @endif
        @if ($school->hasModule('inventory'))
            <button type="button" wire:click="$set('tab', 'inventory')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'inventory' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Inventory</button>
        @endif
        @if ($school->hasModule('staff_payroll'))
            <button type="button" wire:click="$set('tab', 'payroll')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'payroll' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Staff &amp; Payroll</button>
        @endif
        <button type="button" wire:click="$set('tab', 'tickets')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'tickets' ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)]' }}">Parent Helpdesk</button>
    </div>

    @if ($tab === 'certificates')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Generate QR-Verified Certificate / ID Card" class="lg:col-span-5">
                <form wire:submit="issueCertificate" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Student</label>
                        <select wire:model="certStudentId" required class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            @foreach ($students as $st) <option value="{{ $st->id }}">{{ $st->admission_no }} — {{ $st->full_name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Document Type</label>
                        <select wire:model="certType" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="bonafide">Bonafide Certificate (PDF)</option>
                            <option value="transfer">Transfer Certificate / TC (PDF)</option>
                            <option value="id_card">Student QR ID Card (PDF)</option>
                        </select>
                    </div>
                    <x-ui.button type="submit" class="w-full">Generate Branded PDF with QR</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Issued Certificates" class="lg:col-span-7">
                <div class="space-y-2.5 text-xs">
                    @foreach ($certificates as $cert)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--surface-border)] p-3.5">
                            <div>
                                <p class="font-bold text-sm">{{ $cert->certificate_no }} ({{ strtoupper($cert->type) }})</p>
                                <p class="text-[var(--text-muted)]">{{ $cert->student?->full_name }} &bull; Issued {{ $cert->issued_at->format('d M Y') }}</p>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('public.certificate.verify', ['hash' => $cert->verification_hash]) }}" target="_blank" class="rounded-lg border border-[var(--surface-border)] px-2.5 py-1.5 font-semibold">Verify QR</a>
                                @if (isset($certLinks[$cert->id]))
                                    <a href="{{ $certLinks[$cert->id] }}" target="_blank" class="btn-brand rounded-lg px-2.5 py-1.5 font-semibold">PDF</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'transport')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add Bus Route" class="lg:col-span-4 space-y-4">
                <form wire:submit="createRoute" class="space-y-3">
                    <x-ui.input label="Route Name" name="routeName" wire:model="routeName" required placeholder="Gomti Nagar Route 1" />
                    <x-ui.input label="Vehicle No" name="vehicleNo" wire:model="vehicleNo" placeholder="UP-32-AB-1234" />
                    <x-ui.input label="Driver Name" name="driverName" wire:model="driverName" />
                    <x-ui.input label="Driver Phone (Encrypted)" name="driverPhone" wire:model="driverPhone" />
                    <x-ui.input label="Monthly Fee (INR)" name="routeFee" type="number" wire:model="routeFee" required />
                    <x-ui.button type="submit" class="w-full">Save Route</x-ui.button>
                </form>
                <form wire:submit="assignTransport" class="border-t border-[var(--surface-border)] pt-4 space-y-2.5">
                    <p class="text-xs font-bold uppercase text-[var(--text-muted)]">Assign Student</p>
                    <select wire:model="assignStudentId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-2 text-xs">
                        @foreach ($students as $st) <option value="{{ $st->id }}">{{ $st->full_name }}</option> @endforeach
                    </select>
                    <select wire:model="assignRouteId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-2 text-xs">
                        @foreach ($routes as $rt) <option value="{{ $rt->id }}">{{ $rt->name }} (₹{{ $rt->fee_amount }})</option> @endforeach
                    </select>
                    <x-ui.button type="submit" size="sm" variant="secondary" class="w-full">Assign Student</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Routes &amp; Student Assignments" class="lg:col-span-8 space-y-4 text-xs">
                @foreach ($routes as $rt)
                    <div class="flex justify-between rounded-xl border border-[var(--surface-border)] p-3.5">
                        <span><strong>{{ $rt->name }}</strong> ({{ $rt->vehicle_no }}) &bull; Driver: {{ $rt->driver_name }}</span>
                        <span class="font-bold">&#8377;{{ number_format($rt->fee_amount, 0) }}/mo &bull; {{ $rt->assignments_count }} students</span>
                    </div>
                @endforeach
            </x-ui.card>
        </div>
    @elseif ($tab === 'library')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add &amp; Issue Library Book" class="lg:col-span-5 space-y-5">
                <form wire:submit="addBook" class="space-y-2.5">
                    <x-ui.input label="Book Title" name="bookTitle" wire:model="bookTitle" required />
                    <x-ui.input label="Author" name="bookAuthor" wire:model="bookAuthor" />
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.input label="Category" name="bookCategory" wire:model="bookCategory" required />
                        <x-ui.input label="Copies" name="bookCopies" type="number" wire:model="bookCopies" required />
                    </div>
                    <x-ui.button type="submit" size="sm" class="w-full">Add Book</x-ui.button>
                </form>
                <form wire:submit="issueBook" class="border-t border-[var(--surface-border)] pt-4 space-y-2.5">
                    <p class="text-xs font-bold uppercase text-[var(--text-muted)]">Issue Book</p>
                    <select wire:model="issueBookId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-2 text-xs">
                        @foreach ($books as $bk) <option value="{{ $bk->id }}">{{ $bk->title }} ({{ $bk->available_copies }} avail)</option> @endforeach
                    </select>
                    <select wire:model="issueStudentId" class="min-h-[40px] w-full rounded-xl border border-[var(--surface-border)] px-2 text-xs">
                        @foreach ($students as $st) <option value="{{ $st->id }}">{{ $st->full_name }}</option> @endforeach
                    </select>
                    <x-ui.button type="submit" size="sm" variant="secondary" class="w-full">Issue Book</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Active Library Issues" class="lg:col-span-7 text-xs">
                <div class="space-y-2">
                    @foreach ($bookIssues as $iss)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--surface-border)] p-3">
                            <span><strong>{{ $iss->book?->title }}</strong> &rarr; {{ $iss->student?->full_name }} (Due: {{ $iss->due_date->format('d M') }})</span>
                            @if ($iss->returned_date === null)
                                <x-ui.button size="sm" wire:click="returnBook({{ $iss->id }})">Mark Returned</x-ui.button>
                            @else
                                <x-ui.badge variant="success">Returned ({{ $iss->fine_amount > 0 ? 'Fine ₹'.$iss->fine_amount : 'No Fine' }})</x-ui.badge>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'inventory')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Add Stock Item" class="lg:col-span-4">
                <form wire:submit="addInventoryItem" class="space-y-3">
                    <x-ui.input label="Item Name" name="invName" wire:model="invName" required placeholder="School Tie & Belt Set" />
                    <x-ui.input label="Category" name="invCategory" wire:model="invCategory" required />
                    <x-ui.input label="Quantity" name="invQty" type="number" wire:model="invQty" required />
                    <x-ui.input label="Unit Price (INR)" name="invPrice" type="number" wire:model="invPrice" required />
                    <x-ui.button type="submit" class="w-full">Add Stock</x-ui.button>
                </form>
            </x-ui.card>
            <x-ui.card title="Inventory Stock" class="lg:col-span-8 text-xs">
                <div class="space-y-2">
                    @foreach ($inventory as $item)
                        <div class="flex justify-between rounded-xl border border-[var(--surface-border)] p-3">
                            <span><strong>{{ $item->name }}</strong> ({{ $item->category }})</span>
                            <span class="font-bold">Qty: {{ $item->quantity }} &bull; &#8377;{{ number_format((float) $item->unit_price, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'payroll')
        <x-ui.card title="Staff Salary Payroll Runs">
            <div class="mb-4 flex flex-wrap gap-3 items-end">
                <input type="month" wire:model="payrollMonth" class="min-h-[42px] rounded-xl border border-[var(--surface-border)] px-3 text-xs">
                <x-ui.button type="button" wire:click="runMonthlyPayroll">Run Monthly Payroll</x-ui.button>
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach ($payrollRuns as $pr)
                    <div class="flex justify-between rounded-xl border border-[var(--surface-border)] p-3.5">
                        <span><strong>{{ $pr->month_label }}</strong> &bull; {{ $pr->payslips_count }} payslips</span>
                        <span class="font-bold text-emerald-600">Total Payout: &#8377;{{ number_format($pr->total_payout, 2) }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @else
        <x-ui.card title="Parent Feedback &amp; Helpdesk Tickets">
            <div class="space-y-3 text-xs">
                @forelse ($tickets as $tk)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                        <div>
                            <p class="font-bold text-sm">{{ $tk->subject }} <x-ui.badge variant="neutral">{{ ucfirst($tk->category) }}</x-ui.badge></p>
                            <p class="text-[var(--text-muted)]">By {{ $tk->submittedBy?->name }} @if ($tk->student) ({{ $tk->student->full_name }}) @endif</p>
                            <p class="mt-1">{{ $tk->message }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :variant="$tk->status === 'resolved' ? 'success' : 'warning'">{{ ucfirst($tk->status) }}</x-ui.badge>
                            @if ($tk->status !== 'resolved')
                                <x-ui.button size="sm" wire:click="resolveTicket({{ $tk->id }})">Mark Resolved</x-ui.button>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state title="No feedback tickets open" />
                @endforelse
            </div>
        </x-ui.card>
    @endif
</div>

