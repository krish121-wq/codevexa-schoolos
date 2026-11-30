<?php

use App\Http\Controllers\Webhooks\MetaWhatsAppWebhookController;
use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('webhooks')->name('webhooks.')->group(function (): void {
    Route::get('/whatsapp/{school?}', [MetaWhatsAppWebhookController::class, 'verify'])->name('whatsapp.verify');
    Route::post('/whatsapp/{school?}', [MetaWhatsAppWebhookController::class, 'handle'])->name('whatsapp.handle');
    Route::post('/razorpay', RazorpayWebhookController::class)->name('razorpay');
});
