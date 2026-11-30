<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\WhatsAppMessageStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\WebhookEvent;
use App\Models\WhatsAppMessage;
use App\Services\BlindIndexService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetaWhatsAppWebhookController extends Controller
{
    public function verify(Request $request, ?School $school = null): Response
    {
        $mode = (string) $request->query('hub_mode', '');
        $token = (string) $request->query('hub_verify_token', '');
        $challenge = (string) $request->query('hub_challenge', '');

        $expected = $school?->whatsapp_verify_token ?: (string) config('schoolos.whatsapp.verify_token', '');

        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200, ['Content-Type' => 'text/plain']);
        }

        abort(403, 'Invalid WhatsApp webhook verify token.');
    }

    public function handle(
        Request $request,
        BlindIndexService $blind,
        WhatsAppService $whatsapp,
        ?School $school = null,
    ): JsonResponse {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Hub-Signature-256', '');

        $secret = $school?->whatsapp_app_secret ?: (string) config('schoolos.whatsapp.app_secret', '');
        if ($secret === '') {
            abort(403, 'Webhook app secret not configured.');
        }

        $expectedSig = 'sha256='.hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expectedSig, $signature)) {
            abort(403, 'Invalid webhook HMAC signature.');
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['status' => 'ignored']);
        }

        $payloadHash = hash('sha256', $rawBody);
        $eventId = (string) ($payload['entry'][0]['changes'][0]['value']['statuses'][0]['id']
            ?? $payload['entry'][0]['changes'][0]['value']['messages'][0]['id']
            ?? $payloadHash);

        $schoolPrefix = $school !== null ? (string) $school->id : 'global';
        $eventKey = $schoolPrefix.':'.$eventId.':'.($payload['entry'][0]['changes'][0]['value']['statuses'][0]['status'] ?? 'msg');

        if (WebhookEvent::query()->where('provider', 'meta_whatsapp')->where('event_id', $eventKey)->exists()) {
            return response()->json(['status' => 'duplicate_ignored']);
        }

        WebhookEvent::query()->create([
            'school_id' => $school?->id,
            'provider' => 'meta_whatsapp',
            'event_id' => $eventKey,
            'payload_hash' => $payloadHash,
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                foreach ((array) ($value['statuses'] ?? []) as $statusUpdate) {
                    $wamid = (string) ($statusUpdate['id'] ?? '');
                    $state = (string) ($statusUpdate['status'] ?? '');
                    if ($wamid === '') {
                        continue;
                    }

                    $msg = WhatsAppMessage::query()->withoutGlobalScopes()->where('meta_message_id', $wamid)->first();
                    if ($msg !== null) {
                        $updates = [];
                        if ($state === 'delivered') {
                            $updates['status'] = WhatsAppMessageStatus::Delivered;
                            $updates['delivered_at'] = now();
                        } elseif ($state === 'read') {
                            $updates['status'] = WhatsAppMessageStatus::Read;
                            $updates['read_at'] = now();
                        } elseif ($state === 'failed') {
                            $updates['status'] = WhatsAppMessageStatus::Failed;
                            $updates['error_message'] = (string) ($statusUpdate['errors'][0]['title'] ?? 'Delivery failed');
                        }
                        if ($updates !== []) {
                            $msg->update($updates);
                        }
                    }
                }

                foreach ((array) ($value['messages'] ?? []) as $inbound) {
                    $from = (string) ($inbound['from'] ?? '');
                    $bodyText = trim((string) ($inbound['text']['body'] ?? ''));
                    if ($from === '') {
                        continue;
                    }

                    $resolvedSchool = $school;
                    if ($resolvedSchool === null) {
                        $hash = $blind->hashPhone($from);
                        $matched = $hash ? WhatsAppMessage::query()->withoutGlobalScopes()->where('recipient_phone_hash', $hash)->latest('id')->first() : null;
                        $resolvedSchool = $matched ? School::query()->find($matched->school_id) : null;
                    }

                    if ($resolvedSchool === null) {
                        continue;
                    }

                    $upper = strtoupper($bodyText);
                    if (in_array($upper, ['STOP', 'UNSUBSCRIBE'], true)) {
                        $whatsapp->optOut($resolvedSchool->id, $from);
                    } elseif (in_array($upper, ['START', 'SUBSCRIBE'], true)) {
                        $whatsapp->optIn($resolvedSchool->id, $from);
                    }

                    $inboundMsg = new WhatsAppMessage([
                        'school_id' => $resolvedSchool->id,
                        'driver' => 'cloud',
                        'direction' => 'inbound',
                        'recipient_name' => (string) ($value['contacts'][0]['profile']['name'] ?? 'Parent'),
                        'rendered_body' => $bodyText,
                        'status' => WhatsAppMessageStatus::Read,
                        'meta_message_id' => (string) ($inbound['id'] ?? null),
                        'read_at' => now(),
                    ]);
                    $inboundMsg->setRecipientPhone($from);
                    $inboundMsg->save();
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
