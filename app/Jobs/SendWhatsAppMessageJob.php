<?php

namespace App\Jobs;

use App\Jobs\Middleware\RestoreTenantContext;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public int $schoolId,
        public int $whatsappMessageId,
    ) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RestoreTenantContext];
    }

    public function handle(WhatsAppService $whatsapp): void
    {
        $message = WhatsAppMessage::query()->find($this->whatsappMessageId);
        if ($message === null) {
            return;
        }

        $whatsapp->deliverMessage($message);
    }
}
