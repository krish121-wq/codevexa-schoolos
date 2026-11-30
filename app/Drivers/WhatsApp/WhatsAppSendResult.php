<?php

namespace App\Drivers\WhatsApp;

class WhatsAppSendResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $driver,
        public readonly ?string $messageId = null,
        public readonly ?string $errorMessage = null,
        public readonly bool $simulatedDelivered = false,
    ) {}
}
