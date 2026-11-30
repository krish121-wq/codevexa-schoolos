<?php

namespace App\Enums;

enum WhatsAppMessageStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case OptedOut = 'opted_out';
}
