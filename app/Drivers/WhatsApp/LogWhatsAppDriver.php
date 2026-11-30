<?php

namespace App\Drivers\WhatsApp;

use App\Models\School;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogWhatsAppDriver implements WhatsAppDriverInterface
{
    public function send(School $school, WhatsAppMessage $message, string $toPhone, ?string $metaTemplateName = null, string $language = 'en'): WhatsAppSendResult
    {
        $fakeId = 'wamid.log.'.Str::uuid();

        Log::channel('single')->info('[WhatsApp:LOG] Outbound message', [
            'school' => $school->slug,
            'message_id' => $message->id,
            'wamid' => $fakeId,
            'template' => $metaTemplateName,
            'language' => $language,
            'to_masked' => $this->maskPhone($toPhone),
            'body' => $message->rendered_body,
        ]);

        return new WhatsAppSendResult(
            success: true,
            driver: 'log',
            messageId: $fakeId,
            simulatedDelivered: true,
        );
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 4) {
            return '****';
        }

        return substr($phone, 0, 3).str_repeat('*', $len - 6).substr($phone, -3);
    }
}
