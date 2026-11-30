<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Suspended — {{ $school->name }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-6">
    <div class="max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-red-100 text-red-600 font-bold">!</div>
        <h1 class="text-lg font-bold text-slate-900">{{ $school->name }} is Temporarily Unavailable</h1>
        <p class="mt-2 text-sm text-slate-600">
            This school portal has been suspended by the platform administrator.
            @if ($school->suspension_reason)
                <span class="mt-2 block text-xs text-slate-500">Reason: {{ $school->suspension_reason }}</span>
            @endif
        </p>
    </div>
</body>
</html>

