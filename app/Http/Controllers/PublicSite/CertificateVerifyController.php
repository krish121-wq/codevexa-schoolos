<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\TenantContext;
use Illuminate\View\View;

class CertificateVerifyController extends Controller
{
    public function __invoke(string $hash, TenantContext $tenant): View
    {
        $certificate = Certificate::query()
            ->withoutGlobalScopes()
            ->with(['student.schoolClass', 'student.school'])
            ->where('verification_hash', $hash)
            ->first();

        return view('public.verify-certificate', [
            'school' => $certificate?->student?->school ?: $tenant->school(),
            'certificate' => $certificate,
        ]);
    }
}
