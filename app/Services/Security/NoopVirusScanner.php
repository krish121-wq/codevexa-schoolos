<?php

namespace App\Services\Security;

use App\Contracts\VirusScannerInterface;
use Illuminate\Http\UploadedFile;

class NoopVirusScanner implements VirusScannerInterface
{
    public function isClean(UploadedFile $file): bool
    {
        // Reject executable or PHP polyglot payloads at baseline even without ClamAV daemon.
        $extension = strtolower($file->getClientOriginalExtension());
        $blocked = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'vbs', 'ps1'];

        return ! in_array($extension, $blocked, true);
    }
}
