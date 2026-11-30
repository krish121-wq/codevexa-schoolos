<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Fee Receipt {{ $payment->receipt_no }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0A1237; font-size: 12px; margin: 24px; }
        .header { border-bottom: 3px solid {{ $school->primary_color ?: '#0B7C8F' }}; padding-bottom: 12px; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; color: {{ $school->primary_color ?: '#0B7C8F' }}; margin: 0; }
        .subtitle { font-size: 11px; color: #475569; margin: 3px 0 0; }
        .badge { display: inline-block; padding: 3px 8px; background: #DCFCE7; color: #166534; font-weight: bold; font-size: 10px; border-radius: 4px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid td { padding: 4px 6px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #F1F5F9; text-align: left; padding: 8px; border: 1px solid #CBD5E1; font-size: 11px; }
        table.items td { padding: 8px; border: 1px solid #E2E8F0; }
        .right { text-align: right; }
        .total-row { font-weight: bold; background: #F8FAFC; }
        .footer { margin-top: 30px; font-size: 10px; color: #64748B; border-top: 1px dashed #CBD5E1; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $school->name }}</p>
        <p class="subtitle">{{ $school->address ? $school->address.', ' : '' }}{{ $school->city }} {{ $school->state }} &bull; {{ $school->email }}</p>
        <p style="margin-top:8px;"><strong>OFFICIAL FEE RECEIPT</strong> &nbsp; <span class="badge">PAID</span></p>
    </div>

    <table class="grid">
        <tr>
            <td><strong>Receipt No:</strong> {{ $payment->receipt_no }}</td>
            <td class="right"><strong>Date:</strong> {{ $payment->paid_at->format('d M Y, h:i A') }}</td>
        </tr>
        <tr>
            <td><strong>Student:</strong> {{ $student->full_name }} ({{ $student->admission_no }})</td>
            <td class="right"><strong>Invoice No:</strong> {{ $invoice->invoice_no }}</td>
        </tr>
        <tr>
            <td><strong>Class:</strong> {{ $student->schoolClass?->displayName() ?? 'N/A' }}</td>
            <td class="right"><strong>Payment Mode:</strong> {{ strtoupper($payment->payment_mode) }}</td>
        </tr>
        @if ($payment->razorpay_payment_id || $payment->reference_no || $payment->cheque_no)
            <tr>
                <td colspan="2"><strong>Transaction / Ref:</strong> {{ $payment->razorpay_payment_id ?? $payment->cheque_no ?? $payment->reference_no }}</td>
            </tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Fee Head</th>
                <th class="right">Amount (INR)</th>
                <th class="right">Discount</th>
                <th class="right">Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lineItems as $item)
                <tr>
                    <td>{{ $item->feeHead?->name ?? $item->description }}</td>
                    <td class="right">Rs. {{ number_format($item->amount, 2) }}</td>
                    <td class="right">Rs. {{ number_format($item->discount_amount, 2) }}</td>
                    <td class="right">Rs. {{ number_format($item->amount - $item->discount_amount, 2) }}</td>
                </tr>
            @endforeach
            @if ($invoice->late_fee_amount > 0)
                <tr>
                    <td>Late Fee Charge</td>
                    <td class="right">Rs. {{ number_format($invoice->late_fee_amount, 2) }}</td>
                    <td class="right">Rs. 0.00</td>
                    <td class="right">Rs. {{ number_format($invoice->late_fee_amount, 2) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="3">Amount Paid in This Receipt</td>
                <td class="right">Rs. {{ number_format($payment->amount, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3">Remaining Balance on Invoice</td>
                <td class="right">Rs. {{ number_format($invoice->balanceDue(), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        This is a computer-generated receipt from <strong>Codevexa SchoolOS</strong> and requires no physical signature.
    </div>
</body>
</html>

