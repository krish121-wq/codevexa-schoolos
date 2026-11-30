<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationFallbackService
{
    public function sendSms(School $school, string $phone, string $message): bool
    {
        Log::channel('single')->info('[SMS Fallback:LOG]', [
            'school' => $school->slug,
            'phone_masked' => strlen($phone) > 4 ? str_repeat('*', strlen($phone) - 4).substr($phone, -4) : '****',
            'message' => $message,
        ]);

        return true;
    }

    public function sendEmail(School $school, string $email, string $subject, string $body): bool
    {
        Mail::raw($body, static function ($mail) use ($email, $subject, $school): void {
            $mail->to($email)->subject('['.$school->name.'] '.$subject);
        });

        return true;
    }
}
