<x-layouts.public title="Pay School Fees">
    <div class="mx-auto max-w-lg px-4 py-12 sm:px-6">
        <div class="mb-6 text-center">
            <span class="text-xs font-extrabold uppercase tracking-wider text-[var(--brand-primary)]">{{ $school->name }}</span>
            <h1 class="mt-1 text-2xl font-extrabold text-[var(--text-primary)] sm:text-3xl">Pay School Fees Online</h1>
        </div>
        <x-ui.card title="Lookup Pending Invoice" subtitle="Instant branded PDF receipt on payment">
            <form method="POST" action="{{ route('public.pay.lookup') }}" class="space-y-4">
                @csrf
                <x-ui.input label="Student Admission No (e.g. GVS-0001)" name="admission_no" :value="old('admission_no')" required />
                <x-ui.input label="Student Date of Birth" name="dob" type="date" :value="old('dob')" required />
                <div class="flex items-end gap-3">
                    @if ($captcha['image'])
                        <img src="{{ $captcha['image'] }}" alt="{{ $captcha['question'] }}" class="h-11 rounded-xl border border-[var(--surface-border)]">
                    @else
                        <span class="rounded-xl bg-[var(--surface-muted)] px-4 py-2.5 text-sm font-bold">{{ $captcha['question'] }}</span>
                    @endif
                    <div class="flex-1">
                        <x-ui.input label="Security Check ({{ $captcha['question'] }})" name="captcha" required />
                    </div>
                </div>
                <x-ui.button type="submit" size="lg" class="w-full">Find Open Invoice</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.public>

