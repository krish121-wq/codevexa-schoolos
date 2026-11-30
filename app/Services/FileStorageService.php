<?php

namespace App\Services;

use App\Contracts\VirusScannerInterface;
use App\Models\PrivateFile;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class FileStorageService
{
    public function __construct(
        private readonly VirusScannerInterface $scanner,
    ) {}

    /**
     * Validate, virus-scan, rename, and store a file outside public path.
     *
     * @param  list<string>|null  $allowedMimes
     */
    public function store(
        UploadedFile $file,
        string $directory = 'documents',
        ?Model $owner = null,
        ?int $schoolId = null,
        ?array $allowedMimes = null,
    ): PrivateFile {
        $resolvedSchoolId = $schoolId
            ?? ($owner?->getAttribute('school_id') !== null ? (int) $owner->getAttribute('school_id') : null)
            ?? app(TenantContext::class)->id();

        $maxBytes = (int) config('schoolos.security.upload_max_kb', 5120) * 1024;
        if ($file->getSize() === false || $file->getSize() > $maxBytes) {
            throw new InvalidArgumentException('Uploaded file exceeds maximum allowed size.');
        }

        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $allowed = $allowedMimes ?? config('schoolos.security.allowed_upload_mimes', []);
        if (! in_array($mime, $allowed, true)) {
            throw new InvalidArgumentException("Disallowed file MIME type: {$mime}.");
        }

        if (! $this->scanner->isClean($file)) {
            throw new RuntimeException('File failed security/virus scan.');
        }

        $uuid = (string) Str::uuid();
        $extension = $this->safeExtensionForMime($mime, $file->getClientOriginalExtension());
        $prefix = $resolvedSchoolId !== null ? "schools/{$resolvedSchoolId}" : 'platform';
        $relativePath = "{$prefix}/".trim($directory, '/')."/{$uuid}.{$extension}";

        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new RuntimeException('Unable to read uploaded file stream.');
        }

        try {
            Storage::disk('local')->put($relativePath, $stream);
        } finally {
            fclose($stream);
        }

        $checksum = hash_file('sha256', $file->getRealPath()) ?: null;

        return PrivateFile::query()->create([
            'id' => $uuid,
            'school_id' => $resolvedSchoolId,
            'disk' => 'local',
            'path' => $relativePath,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'mime_type' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'checksum' => $checksum,
            'scan_status' => 'clean',
            'owner_type' => $owner !== null ? $owner::class : null,
            'owner_id' => $owner !== null ? (int) $owner->getKey() : null,
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function storeGeneratedContent(
        string $contents,
        string $filename,
        string $mimeType,
        string $directory = 'generated',
        ?Model $owner = null,
        ?int $schoolId = null,
    ): PrivateFile {
        $resolvedSchoolId = $schoolId
            ?? ($owner?->getAttribute('school_id') !== null ? (int) $owner->getAttribute('school_id') : null)
            ?? app(TenantContext::class)->id();

        $uuid = (string) Str::uuid();
        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'pdf';
        $prefix = $resolvedSchoolId !== null ? "schools/{$resolvedSchoolId}" : 'platform';
        $relativePath = "{$prefix}/".trim($directory, '/')."/{$uuid}.{$extension}";

        Storage::disk('local')->put($relativePath, $contents);

        return PrivateFile::query()->create([
            'id' => $uuid,
            'school_id' => $resolvedSchoolId,
            'disk' => 'local',
            'path' => $relativePath,
            'original_name' => Str::limit(basename($filename), 240, ''),
            'mime_type' => $mimeType,
            'size_bytes' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'scan_status' => 'clean',
            'owner_type' => $owner !== null ? $owner::class : null,
            'owner_id' => $owner !== null ? (int) $owner->getKey() : null,
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function signedUrl(PrivateFile $file, int $minutes = 15): string
    {
        return URL::temporarySignedRoute(
            'files.signed',
            now()->addMinutes($minutes),
            ['file' => $file->id]
        );
    }

    private function safeExtensionForMime(string $mime, string $fallbackExtension): string
    {
        return match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/csv' => 'csv',
            default => preg_replace('/[^a-z0-9]/i', '', strtolower($fallbackExtension)) ?: 'bin',
        };
    }
}
