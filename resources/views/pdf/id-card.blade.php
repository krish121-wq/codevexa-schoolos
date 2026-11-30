<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student ID Card</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0A1237; margin: 16px; border: 2px solid {{ $school->primary_color ?: '#0B7C8F' }}; border-radius: 10px; padding: 14px; }
        .top { background: {{ $school->primary_color ?: '#0B7C8F' }}; color: #fff; padding: 10px; text-align: center; border-radius: 6px; }
        .info { margin-top: 14px; font-size: 11px; line-height: 1.7; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:14px;font-weight:bold;">{{ $school->name }}</div>
        <div style="font-size:10px;">STUDENT IDENTITY CARD &bull; {{ $school->academic_year_label }}</div>
    </div>

    <div class="info">
        <p style="font-size:14px;font-weight:bold;margin:4px 0;">{{ $student->full_name }}</p>
        <p><strong>Adm No:</strong> {{ $student->admission_no }}</p>
        <p><strong>Class:</strong> {{ $student->schoolClass?->displayName() ?? '-' }} | <strong>Roll:</strong> {{ $student->roll_no ?? '-' }}</p>
        <p><strong>Blood Group:</strong> {{ $student->blood_group ?: '-' }}</p>
        <p><strong>Guardian:</strong> {{ $student->primaryGuardian()?->name ?? '-' }} ({{ $student->primaryGuardian()?->phone ?? '-' }})</p>
    </div>

    <div style="margin-top:12px;text-align:center;">
        <img src="{{ $qrDataUri }}" width="72" height="72" alt="QR">
        <div style="font-size:9px;color:#64748B;">ID: {{ $certificate->certificate_no }}</div>
    </div>
</body>
</html>

