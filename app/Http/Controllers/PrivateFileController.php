<?php

namespace App\Http\Controllers;

use App\Models\PrivateFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function show(Request $request, string $file): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired file link.');
        }

        /** @var PrivateFile $record */
        $record = PrivateFile::query()->withoutGlobalScopes()->findOrFail($file);

        Gate::authorize('view', $record);

        if (! Storage::disk($record->disk)->exists($record->path)) {
            abort(404);
        }

        return Storage::disk($record->disk)->response($record->path, $record->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function publicAsset(string $file): StreamedResponse
    {
        /** @var PrivateFile $record */
        $record = PrivateFile::query()
            ->withoutGlobalScopes()
            ->where('id', $file)
            ->where('path', 'like', '%/public-media/%')
            ->firstOrFail();

        if (! Storage::disk($record->disk)->exists($record->path)) {
            abort(404);
        }

        return Storage::disk($record->disk)->response($record->path, $record->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
