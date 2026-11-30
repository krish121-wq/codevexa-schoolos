<x-layouts.public title="Verifying Payment">
    <div class="mx-auto max-w-lg px-4 py-12 sm:px-6 text-center">
        <x-ui.card title="Payment Submitted">
            <p class="text-sm text-[var(--text-muted)]">
                Your payment for <strong>{{ $invoice->invoice_no }}</strong> is being verified directly with Razorpay servers via webhook.
                Once confirmed, your official receipt PDF will be sent automatically via WhatsApp.
            </p>
            <p class="mt-4 text-xs font-bold">Current Invoice Status: {{ $invoice->status->label() }}</p>
            <a href="{{ route('public.pay.checkout', ['token' => $invoice->payment_link_token]) }}" class="btn-brand mt-5 inline-block rounded-xl px-5 py-2.5 text-xs font-semibold">Refresh Status</a>
        </x-ui.card>
    </div>
</x-layouts.public>

