<?php

namespace App\Drivers\WhatsApp;

use App\Models\School;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use Throwable;

class CloudWhatsAppDriver implements WhatsAppDriverInterface
{
    public function send(School $school, WhatsAppMessage $message, string $toPhone, ?string $metaTemplateName = null, string $language = 'en'): WhatsAppSendResult
    {
        $phoneNumberId = $school->whatsapp_phone_number_id ?: (string) config('schoolos.whatsapp.default_phone_number_id', '');
        $accessToken = $school->whatsapp_access_token ?: (string) config('schoolos.whatsapp.default_access_token', '');

        if ($phoneNumberId === '' || $accessToken === '') {
            return new WhatsAppSendResult(
                success: false,
                driver: 'cloud',
                errorMessage: 'WhatsApp Cloud credentials are not configured for this school.'
            );
        }

        $version = (string) config('schoolos.whatsapp.graph_version', 'v21.0');
        $endpoint = "https://graph.facebook.com/{$version}/{$phoneNumberId}/messages";
        $recipient = ltrim(preg_replace('/\D+/', '', $toPhone) ?? '', '+');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $recipient,
        ];

        if ($metaTemplateName !== null && $metaTemplateName !== '') {
            $parameters = [];
            foreach ((array) ($message->variables_json ?? []) as $val) {
                $parameters[] = ['type' => 'text', 'text' => (string) $val];
            }

            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $metaTemplateName,
                'language' => ['code' => $language === 'hi' ? 'hi' : 'en_US'],
                'components' => $parameters === [] ? [] : [
                    [
                        'type' => 'body',
                        'parameters' => $parameters,
                    ],
                ],
            ];
        } else {
            $payload['type'] = 'text';
            $payload['text'] = [
                'preview_url' => false,
                'body' => (string) $message->rendered_body,
            ];
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->acceptJson()
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $wamid = $response->json('messages.0.id');

                return new WhatsAppSendResult(
                    success: true,
                    driver: 'cloud',
                    messageId: is_string($wamid) ? $wamid : null,
                );
            }

            $errorMsg = (string) ($response->json('error.message') ?? ('HTTP '.$response->status()));

            return new WhatsAppSendResult(
                success: false,
                driver: 'cloud',
                errorMessage: $errorMsg,
            );
        } catch (Throwable $e) {
            return new WhatsAppSendResult(
                success: false,
                driver: 'cloud',
                errorMessage: $e->getMessage(),
            );
        }
    }
}
