<?php

use App\Http\Controllers\PublicSite\PwaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', static fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
    ]))->name('api.health');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', static fn (Request $request) => response()->json([
            'id' => $request->user()?->id,
            'name' => $request->user()?->name,
            'email' => $request->user()?->email,
            'school_id' => $request->user()?->school_id,
            'is_super_admin' => $request->user()?->isSuperAdmin(),
        ]))->name('api.me');

        Route::post('/push-subscriptions', [PwaController::class, 'subscribePush'])->name('api.push.subscribe');
        Route::delete('/push-subscriptions', [PwaController::class, 'unsubscribePush'])->name('api.push.unsubscribe');
    });
});
