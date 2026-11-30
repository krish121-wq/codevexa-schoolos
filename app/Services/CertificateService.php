<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\School;
use App\Models\Student;
use App\Support\SequenceGenerator;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class CertificateService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly FileStorageService $files,
    ) {}

    /**
     * Issue a Bonafide Certificate, Transfer Certificate (tc), or Student ID Card (id_card) PDF with QR verification.
     *
     * @param  array<string, mixed>  $payload
     */
    public function issue(School $school, Student $student, string $type, array $payload = [], ?int $actorId = null): Certificate
    {
        $student->loadMissing(['schoolClass', 'guardians']);

        $prefixKey = match ($type) {
            'transfer' => 'tc',
            'id_card' => 'idcard',
            default => 'bonafide',
        };
        $seq = SequenceGenerator::next($school->id, $prefixKey);
        $certNo = SequenceGenerator::format(($school->admission_prefix ?: 'SCH').'-'.strtoupper($prefixKey), $seq, 4);
        $hash = hash('sha256', $school->id.'|'.$certNo.'|'.Str::uuid());

        /** @var Certificate $certificate */
        $certificate = Certificate::query()->withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'type' => $type,
            'certificate_no' => $certNo,
            'verification_hash' => $hash,
            'payload_json' => $payload,
            'issued_by_id' => $actorId,
            'issued_at' => now(),
        ]);

        if ($type === 'transfer') {
            $student->update(['status' => 'transferred']);
        }

        $verifyUrl = route('public.certificate.verify', ['hash' => $hash]);
        $qrSvg = $this->qrDataUri($verifyUrl);

        $viewName = $type === 'id_card' ? 'pdf.id-card' : 'pdf.certificate';
        $html = view($viewName, [
            'school' => $school,
            'student' => $student,
            'certificate' => $certificate,
            'qrDataUri' => $qrSvg,
            'verifyUrl' => $verifyUrl,
        ])->render();

        $pdfBytes = Pdf::loadHTML($html)->setPaper($type === 'id_card' ? 'a6' : 'a4')->output();

        $file = $this->files->storeGeneratedContent(
            contents: $pdfBytes,
            filename: strtolower($certNo).'.pdf',
            mimeType: 'application/pdf',
            directory: 'certificates',
            owner: $certificate,
            schoolId: $school->id,
        );

        $certificate->update(['file_id' => $file->id]);

        $this->audit->log(
            event: 'certificate.issued',
            auditable: $certificate,
            newValues: ['type' => $type, 'certificate_no' => $certNo],
            schoolId: $school->id,
        );

        return $certificate;
    }

    private function qrDataUri(string $payload): string
    {
        $renderer = new ImageRenderer(new RendererStyle(85), new SvgImageBackEnd);
        $writer = new Writer($renderer);
        $svg = $writer->writeString($payload);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
