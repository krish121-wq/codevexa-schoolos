<?php

namespace App\Drivers\WhatsApp;

use App\Models\School;
use App\Models\WhatsAppMessage;

interface WhatsAppDriverInterface
{
    public function send(School $school, WhatsAppMessage $message, string $toPhone, ?string $metaTemplateName = null, string $language = 'en'): WhatsAppSendResult;
}
