<x-layouts.public title="Fee Checkout">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-500/10 p-4 text-xs font-semibold text-emerald-700">{{ session('status') }}</div>
        @endif

        <x-ui.card title="Fee Invoice {{ $invoice->invoice_no }}" subtitle="{{ $school->name }} &bull; {{ $invoice->billing_period }}">
            <div class="mb-4 grid gap-2 rounded-xl bg-[var(--surface-bg)] p-4 text-xs sm:grid-cols-2">
                <p><strong>Student:</strong> {{ $invoice->student?->full_name }} ({{ $invoice->student?->admission_no }})</p>
                <p><strong>Class:</strong> {{ $invoice->student?->schoolClass?->displayName() ?? '-' }}</p>
                <p><strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}</p>
                <p><strong>Status:</strong> <x-ui.badge :variant="$invoice->status->badgeVariant()">{{ $invoice->status->label() }}</x-ui.badge></p>
            </div>

            <table class="w-full text-left text-xs">
                <thead class="border-b border-[var(--surface-border)] text-[var(--text-muted)]">
                    <tr><th class="py-2">Description</th><th class="py-2 text-right">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-[var(--surface-border)]">
                    @foreach ($invoice->lineItems as $item)
                        <tr>
                            <td class="py-2">{{ $item->feeHead?->name ?? $item->description }}</td>
                            <td class="py-2 text-right">&#8377;{{ number_format($item->amount - $item->discount_amount, 2) }}</td>
                        </tr>
                    @endforeach
                    @if ($invoice->late_fee_amount > 0)
                        <tr><td class="py-2 text-red-600">Late Fee</td><td class="py-2 text-right text-red-600">&#8377;{{ number_format($invoice->late_fee_amount, 2) }}</td></tr>
                    @endif
                    <tr class="font-bold text-sm">
                        <td class="py-3">Balance Payable Now</td>
                        <td class="py-3 text-right text-[var(--brand-primary)]">&#8377;{{ number_format($balance, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            @if ($balance > 0 && $order)
                <div class="mt-6 space-y-3">
                    @if (! $order['is_demo'])
                        <button type="button" id="rzp-pay-btn" class="btn-brand w-full rounded-xl py-3 text-sm font-bold cursor-pointer">
                            Pay &#8377;{{ number_format($balance, 2) }} via Razorpay (UPI / Card / Netbanking)
                        </button>
                        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                        <script>
                            document.getElementById('rzp-pay-btn')?.addEventListener('click', function () {
                                const options = {
                                    key: @json($order['key_id']),
                                    amount: @json($order['amount_paise']),
                                    currency: "INR",
                                    name: @json($school->name),
                                    description: "Invoice " + @json($invoice->invoice_no),
                                    order_id: @json($order['order_id']),
                                    handler: function () {
                                        window.location.href = @json(route('public.pay.pending', ['token' => $invoice->payment_link_token]));
                                    },
                                };
                                new window.Razorpay(options).open();
                            });
                        </script>
                    @elseif (config('schoolos.demo_mode'))
                        <form method="POST" action="{{ route('public.pay.demo-simulate', ['token' => $invoice->payment_link_token]) }}">
                            @csrf
                            <x-ui.button type="submit" size="lg" variant="accent" class="w-full">
                                Simulate Razorpay Webhook Capture (Demo Mode)
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            @else
                <div class="mt-6 rounded-xl bg-emerald-500/10 p-4 text-center text-xs font-semibold text-emerald-700">
                    This invoice is completely paid.
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.public>

