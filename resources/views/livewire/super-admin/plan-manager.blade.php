<div class="grid gap-6 lg:grid-cols-12">
    <x-ui.card :title="$editingId ? 'Edit SaaS Plan' : 'Create SaaS Plan'" class="lg:col-span-5">
        <form wire:submit="save" class="space-y-4">
            <x-ui.input label="Plan Name" name="name" wire:model="name" required placeholder="Growth" />
            <x-ui.input label="Slug" name="slug" wire:model="slug" required placeholder="growth" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input label="Monthly Price (INR)" name="price_monthly" type="number" wire:model="price_monthly" required />
                <x-ui.input label="WhatsApp / Month" name="monthly_whatsapp_limit" type="number" wire:model="monthly_whatsapp_limit" required />
                <x-ui.input label="Max Students" name="max_students" type="number" wire:model="max_students" required />
                <x-ui.input label="Max Staff" name="max_staff" type="number" wire:model="max_staff" required />
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold text-[var(--text-primary)]">Included Modules</p>
                <div class="grid max-h-56 gap-2 overflow-y-auto sm:grid-cols-2">
                    @foreach ($allModules as $key => $label)
                        <label class="flex items-center gap-2 rounded-lg border border-[var(--surface-border)] p-2 text-xs">
                            <input type="checkbox" value="{{ $key }}" wire:model="features">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <x-ui.button type="submit" class="w-full">{{ $editingId ? 'Update Plan' : 'Save Plan' }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card title="Available SaaS Plans" class="lg:col-span-7">
        <div class="space-y-3">
            @foreach ($plans as $plan)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                    <div>
                        <p class="text-sm font-bold text-[var(--text-primary)]">{{ $plan->name }} <span class="text-xs font-normal text-[var(--text-muted)]">(&#8377;{{ number_format($plan->price_monthly) }}/mo)</span></p>
                        <p class="mt-0.5 text-xs text-[var(--text-muted)]">
                            Up to {{ number_format($plan->max_students) }} students &bull; {{ number_format($plan->monthly_whatsapp_limit) }} WA msgs/mo &bull; {{ count($plan->features_json ?? []) }} modules
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="primary">{{ $plan->schools_count }} schools</x-ui.badge>
                        <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $plan->id }})">Edit</x-ui.button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</div>

