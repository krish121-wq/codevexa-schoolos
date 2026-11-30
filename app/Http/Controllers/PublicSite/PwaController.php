<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    public function manifest(TenantContext $tenant): JsonResponse
    {
        $school = $tenant->school();
        $name = $school !== null ? $school->name : 'Codevexa SchoolOS';
        $shortName = $school !== null ? ($school->admission_prefix ?: 'SchoolOS') : 'SchoolOS';
        $theme = $school !== null ? ($school->primary_color ?: '#0B7C8F') : '#0B7C8F';

        return response()->json([
            'name' => $name,
            'short_name' => $shortName,
            'start_url' => '/portal',
            'display' => 'standalone',
            'background_color' => '#F5F7F8',
            'theme_color' => $theme,
            'icons' => [
                [
                    'src' => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 192"><rect width="192" height="192" rx="40" fill="'.$theme.'"/><text x="96" y="122" font-size="78" font-family="Arial,sans-serif" font-weight="bold" text-anchor="middle" fill="white">'.htmlspecialchars(substr($shortName, 0, 2)).'</text></svg>'),
                    'sizes' => '192x192',
                    'type' => 'image/svg+xml',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    public function serviceWorker(): Response
    {
        $js = <<<'JS'
const CACHE_NAME = 'schoolos-shell-v1';
self.addEventListener('install', (event) => {
    self.skipWaiting();
});
self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});
self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : { title: 'SchoolOS Update', body: 'New school notification available.' };
    event.waitUntil(
        self.registration.showNotification(data.title || 'SchoolOS', {
            body: data.body || '',
            data: { url: data.url || '/portal' },
        })
    );
});
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || '/portal';
    event.waitUntil(clients.openWindow(url));
});
JS;

        return response($js, 200, ['Content-Type' => 'application/javascript']);
    }

    public function subscribePush(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->school_id === null, 403);

        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'public_key' => ['nullable', 'string', 'max:300'],
            'auth_token' => ['nullable', 'string', 'max:300'],
        ]);

        $hash = hash('sha256', $validated['endpoint']);

        PushSubscription::query()->withoutGlobalScopes()->updateOrCreate(
            ['user_id' => $user->id, 'endpoint_hash' => $hash],
            [
                'school_id' => $user->school_id,
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['public_key'] ?? null,
                'auth_token' => $validated['auth_token'] ?? null,
            ]
        );

        return response()->json(['status' => 'subscribed']);
    }

    public function unsubscribePush(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $endpoint = (string) $request->input('endpoint', '');
        if ($endpoint !== '') {
            PushSubscription::query()->withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('endpoint_hash', hash('sha256', $endpoint))
                ->delete();
        }

        return response()->json(['status' => 'unsubscribed']);
    }
}
