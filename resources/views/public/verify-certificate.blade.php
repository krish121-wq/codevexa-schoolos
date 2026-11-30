<x-layouts.public title="Certificate Verification">
    <div class="mx-auto max-w-xl px-4 py-12 sm:px-6">
        <x-ui.card title="Official Document Verification">
            @if ($certificate === null)
                <x-ui.empty-state title="Certificate Not Found" description="The verification code scanned is invalid or revoked." />
            @else
                <div class="space-y-3 text-sm">
                    <div class="rounded-xl bg-emerald-500/10 p-4 text-center">
                        <x-ui.badge variant="success">Verified Authentic Document</x-ui.badge>
                        <p class="mt-2 text-lg font-bold text-[var(--text-primary)]">{{ strtoupper($certificate->type) }} &bull; {{ $certificate->certificate_no }}</p>
                    </div>
                    <p><strong>Student:</strong> {{ $certificate->student?->full_name }}</p>
                    <p><strong>Admission No:</strong> {{ $certificate->student?->admission_no }}</p>
                    <p><strong>Class:</strong> {{ $certificate->student?->schoolClass?->displayName() ?? 'N/A' }}</p>
                    <p><strong>Issued On:</strong> {{ $certificate->issued_at->format('d M Y') }}</p>
                    <p><strong>School:</strong> {{ $certificate->student?->school?->name }}</p>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.public>

