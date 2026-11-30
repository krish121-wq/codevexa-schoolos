<?php

namespace App\Services;

use App\Models\FeeInvoice;
use App\Models\School;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RazorpayGateway
{
    /**
     * @return array{order_id: string, amount_paise: int, currency: string, key_id: string, is_demo: bool}
     */
    public function createOrder(School $school, FeeInvoice $invoice, float $amountInRupees): array
    {
        $keyId = $school->razorpay_key_id ?: (string) config('schoolos.razorpay.key_id', '');
        $keySecret = $school->razorpay_key_secret ?: (string) config('schoolos.razorpay.key_secret', '');
        $amountPaise = (int) round($amountInRupees * 100);

        if ($keyId === '' || $keySecret === '') {
            return [
                'order_id' => 'order_demo_'.Str::random(12),
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'key_id' => 'rzp_test_demo',
                'is_demo' => true,
            ];
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => $invoice->invoice_no,
                'notes' => [
                    'school_id' => (string) $school->id,
                    'invoice_id' => (string) $invoice->id,
                    'invoice_token' => (string) $invoice->payment_link_token,
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to create Razorpay order: HTTP '.$response->status());
        }

        return [
            'order_id' => (string) $response->json('id'),
            'amount_paise' => (int) ($response->json('amount') ?? $amountPaise),
            'currency' => (string) ($response->json('currency') ?? 'INR'),
            'key_id' => $keyId,
            'is_demo' => false,
        ];
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader, string $webhookSecret): bool
    {
        if ($webhookSecret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }

    public function verifyCheckoutSignature(string $orderId, string $paymentId, string $signature, string $keySecret): bool
    {
        if ($keySecret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $keySecret);

        return hash_equals($expected, $signature);
    }
}
