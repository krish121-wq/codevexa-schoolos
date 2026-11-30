<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\School;
use App\Models\WebhookEvent;
use App\Services\FeeService;
use App\Services\RazorpayGateway;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        RazorpayGateway $gateway,
        FeeService $fees,
    ): JsonResponse {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['status' => 'ignored']);
        }

        $paymentEntity = (array) ($payload['payload']['payment']['entity'] ?? []);
        $notes = (array) ($paymentEntity['notes'] ?? []);
        $invoiceToken = (string) ($notes['invoice_token'] ?? '');
        $invoiceId = $notes['invoice_id'] ?? null;

        /** @var FeeInvoice|null $invoice */
        $invoice = $invoiceToken !== ''
            ? FeeInvoice::query()->withoutGlobalScopes()->where('payment_link_token', $invoiceToken)->first()
            : ($invoiceId ? FeeInvoice::query()->withoutGlobalScopes()->find((int) $invoiceId) : null);

        if ($invoice === null) {
            return response()->json(['status' => 'invoice_not_found'], 404);
        }

        $school = School::query()->findOrFail($invoice->school_id);
        $secret = $school->razorpay_webhook_secret ?: (string) config('schoolos.razorpay.webhook_secret', '');

        if (! $gateway->verifyWebhookSignature($rawBody, $signature, $secret)) {
            abort(403, 'Invalid Razorpay webhook signature.');
        }

        $paymentId = (string) ($paymentEntity['id'] ?? '');
        $eventName = (string) ($payload['event'] ?? '');
        $eventId = $request->header('X-Razorpay-Event-Id') ?: ($eventName.':'.$paymentId);

        if (WebhookEvent::query()->where('provider', 'razorpay')->where('event_id', $eventId)->exists()) {
            return response()->json(['status' => 'duplicate_ignored']);
        }

        WebhookEvent::query()->create([
            'school_id' => $school->id,
            'provider' => 'razorpay',
            'event_id' => $eventId,
            'payload_hash' => hash('sha256', $rawBody),
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        if ($eventName === 'payment.captured' && $paymentId !== '') {
            $amountRupees = round(((int) ($paymentEntity['amount'] ?? 0)) / 100, 2);
            if ($amountRupees > 0) {
                app(TenantContext::class)->runAs($school, static function () use ($fees, $invoice, $amountRupees, $paymentEntity, $paymentId, $signature): void {
                    $fees->recordPayment(
                        invoice: $invoice,
                        amount: $amountRupees,
                        mode: 'razorpay',
                        meta: [
                            'razorpay_order_id' => $paymentEntity['order_id'] ?? null,
                            'razorpay_payment_id' => $paymentId,
                            'razorpay_signature' => $signature,
                        ],
                    );
                });
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
