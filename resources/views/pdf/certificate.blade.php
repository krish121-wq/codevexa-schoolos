<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper($certificate->type) }} Certificate</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0A1237; margin: 36px; border: 4px double {{ $school->primary_color ?: '#0B7C8F' }}; padding: 28px; }
        .title { font-size: 22px; font-weight: bold; color: {{ $school->primary_color ?: '#0B7C8F' }}; text-align: center; margin: 0; }
        .sub { text-align: center; font-size: 11px; color: #475569; margin-top: 4px; }
        .heading { text-align: center; font-size: 16px; font-weight: bold; margin: 24px 0; text-decoration: underline; }
        .body-text { font-size: 13px; line-height: 1.8; margin: 18px 0; }
        .footer { margin-top: 48px; width: 100%; }
    </style>
</head>
<body>
    <p class="title">{{ $school->name }}</p>
    <p class="sub">{{ $school->address ? $school->address.', ' : '' }}{{ $school->city }} {{ $school->state }} &bull; {{ $school->email }}</p>

    <p style="font-size:11px;margin-top:18px;">
        <strong>Certificate No:</strong> {{ $certificate->certificate_no }}
        <span style="float:right;"><strong>Date:</strong> {{ $certificate->issued_at->format('d M Y') }}</span>
    </p>

    <p class="heading">
        {{ $certificate->type === 'transfer' ? 'TRANSFER CERTIFICATE (TC)' : 'BONAFIDE STUDENT CERTIFICATE' }}
    </p>

    <div class="body-text">
        This is to certify that <strong>{{ $student->full_name }}</strong> (Admission No: <strong>{{ $student->admission_no }}</strong>),
        child of <strong>{{ $student->primaryGuardian()?->name ?? 'Parent/Guardian' }}</strong>,
        has been a bonafide student of this institution studying in Class <strong>{{ $student->schoolClass?->displayName() ?? '-' }}</strong>
        during Academic Session <strong>{{ $school->academic_year_label }}</strong>.
        @if ($student->dob)
            As per school records, their Date of Birth is <strong>{{ $student->dob->format('d M Y') }}</strong>.
        @endif
        @if ($certificate->type === 'transfer')
            All school dues stand cleared and the student is granted an honourable Transfer Certificate.
        @else
            Their conduct and character during their stay at school have been satisfactory.
        @endif
    </div>

    <table class="footer">
        <tr>
            <td>
                <img src="{{ $qrDataUri }}" width="70" height="70" alt="Verify QR"><br>
                <span style="font-size:9px;color:#64748B;">Scan to verify authenticity</span>
            </td>
            <td style="text-align:right;vertical-align:bottom;">
                <p style="border-top:1px solid #0A1237;display:inline-block;padding-top:4px;font-size:12px;font-weight:bold;">Principal / Authorized Signatory</p>
            </td>
        </tr>
    </table>
</body>
</html>

