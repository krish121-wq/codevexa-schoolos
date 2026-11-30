<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report Card</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0A1237; font-size: 12px; margin: 22px; }
        .header { border-bottom: 3px solid {{ $school->primary_color ?: '#0B7C8F' }}; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 20px; font-weight: bold; color: {{ $school->primary_color ?: '#0B7C8F' }}; margin: 0; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 4px 6px; font-size: 11px; }
        table.marks { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.marks th { background: {{ $school->primary_color ?: '#0B7C8F' }}; color: #fff; padding: 7px; text-align: left; font-size: 11px; }
        table.marks td { border: 1px solid #CBD5E1; padding: 7px; font-size: 11px; }
        .summary { margin-top: 16px; background: #F8FAFC; border: 1px solid #E2E8F0; padding: 12px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .pass { color: #166534; font-weight: bold; }
        .fail { color: #DC2626; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <table width="100%">
            <tr>
                <td>
                    <p class="title">{{ $school->name }}</p>
                    <p style="margin:2px 0;color:#475569;font-size:11px;">PROGRESS REPORT CARD &bull; {{ strtoupper($exam->name) }}</p>
                </td>
                <td class="right">
                    <img src="{{ $qrDataUri }}" width="64" height="64" alt="QR">
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Student Name:</strong> {{ $student->full_name }}</td>
            <td><strong>Admission No:</strong> {{ $student->admission_no }}</td>
        </tr>
        <tr>
            <td><strong>Class:</strong> {{ $student->schoolClass?->displayName() ?? '-' }}</td>
            <td><strong>Roll No:</strong> {{ $student->roll_no ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Date of Birth:</strong> {{ $student->dob?->format('d M Y') ?? '-' }}</td>
            <td><strong>Attendance:</strong> {{ $attTotal > 0 ? "{$attPresent} / {$attTotal} days" : 'N/A' }}</td>
        </tr>
    </table>

    <table class="marks">
        <thead>
            <tr>
                <th>Subject</th>
                <th class="center">Max Marks</th>
                <th class="center">Pass Marks</th>
                <th class="center">Obtained</th>
                <th class="center">Grade</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($subjects as $sub)
                @php $entry = $marks->get($sub->id); @endphp
                <tr>
                    <td>{{ $sub->subject?->name ?? 'Subject' }}</td>
                    <td class="center">{{ number_format($sub->max_marks, 0) }}</td>
                    <td class="center">{{ number_format($sub->passing_marks, 0) }}</td>
                    <td class="center">{{ $entry?->is_absent ? 'AB' : number_format((float) ($entry?->marks_obtained ?? 0), 1) }}</td>
                    <td class="center">{{ $entry?->grade ?? '-' }}</td>
                    <td>{{ $entry?->remarks ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <table width="100%">
            <tr>
                <td><strong>Total Marks:</strong> {{ $result->total_obtained }} / {{ $result->total_max }}</td>
                <td><strong>Percentage:</strong> {{ number_format($result->percentage, 2) }}%</td>
                <td><strong>Grade:</strong> {{ $result->overall_grade }}</td>
                <td><strong>Class Rank:</strong> #{{ $result->class_rank }}</td>
                <td><strong>Result:</strong> <span class="{{ $result->result_status === 'pass' ? 'pass' : 'fail' }}">{{ strtoupper($result->result_status) }}</span></td>
            </tr>
        </table>
        @if ($result->teacher_remarks)
            <p style="margin-top:8px;font-size:11px;"><strong>Class Teacher Remarks:</strong> {{ $result->teacher_remarks }}</p>
        @endif
    </div>
</body>
</html>

