<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface VirusScannerInterface
{
    /**
     * Scan an uploaded file before persisting to private storage.
     * Should return true if clean, false if infected/rejected.
     */
    public function isClean(UploadedFile $file): bool;
}
