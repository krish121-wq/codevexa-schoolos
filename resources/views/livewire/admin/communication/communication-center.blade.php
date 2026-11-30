<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[var(--text-primary)]">Notices &amp; WhatsApp Automation Center</h1>
            <p class="text-sm text-[var(--text-muted)]">1-click school broadcasts, Meta Cloud / Demo Phone Chat Preview, EN/HI templates &amp; opt-out guardrails.</p>
        </div>
        <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-4 py-2 text-xs">
            <span class="text-[var(--text-muted)]">Monthly WhatsApp Quota:</span>
            <strong class="ml-1 text-[var(--brand-primary)]">{{ number_format($monthlyUsed) }} / {{ number_format($monthlyLimit) }}</strong>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @foreach (['notices' => 'Notices & Broadcasts', 'simulator' => 'Phone Chat Preview & Logs', 'rules' => 'Automation Rules', 'templates' => 'Templates (EN/HI)'] as $k => $l)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === $k ? 'btn-brand' : 'border border-[var(--surface-border)] bg-[var(--surface-card)] text-[var(--text-primary)]' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if ($tab === 'notices')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Compose School Notice" class="lg:col-span-5">
                <form wire:submit="sendNotice" class="space-y-3.5">
                    <x-ui.input label="Notice Title" name="noticeTitle" wire:model="noticeTitle" required placeholder="e.g. Winter Timing & PTM Notice" />
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Message</label>
                        <textarea wire:model="noticeBody" rows="4" required class="w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] p-3 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Audience</label>
                        <select wire:model.live="noticeAudience" class="min-h-[42px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                            <option value="all">All Active Parents</option>
                            <option value="class">Selected Classes</option>
                            <option value="staff">All School Staff</option>
                        </select>
                    </div>
                    @if ($noticeAudience === 'class')
                        <div class="grid max-h-36 grid-cols-2 gap-1.5 overflow-y-auto rounded-xl border border-[var(--surface-border)] p-2.5 text-xs">
                            @foreach ($classes as $cls)
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" value="{{ $cls->id }}" wire:model="noticeTargetClassIds">
                                    <span>{{ $cls->displayName() }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-4 text-xs">
                        <label class="flex items-center gap-1.5"><input type="checkbox" value="whatsapp" wire:model="noticeChannels"> WhatsApp</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" value="app" wire:model="noticeChannels"> Portal In-App</label>
                        <label class="flex items-center gap-1.5"><input type="checkbox" value="sms" wire:model="noticeChannels"> SMS Fallback</label>
                        <label class="flex items-center gap-1.5 font-semibold text-red-600"><input type="checkbox" wire:model="noticeEmergency"> Emergency Priority</label>
                    </div>
                    <x-ui.input label="Schedule For Later (Optional)" name="noticeScheduledAt" type="datetime-local" wire:model="noticeScheduledAt" />
                    <input type="file" wire:model="noticeAttachment" accept=".pdf,.jpg,.jpeg,.png" class="text-xs">
                    <x-ui.button type="submit" class="w-full">Broadcast Notice</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Delivery Dashboard" class="lg:col-span-7">
                <div class="space-y-3 text-xs">
                    @forelse ($notices as $notice)
                        @php
                            $del = $notice->deliveries;
                            $delivered = $del->where('status', 'delivered')->count() + $del->where('status', 'sent')->count();
                            $failed = $del->where('status', 'failed')->count();
                        @endphp
                        <div class="rounded-xl border border-[var(--surface-border)] bg-[var(--surface-bg)] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-bold text-[var(--text-primary)]">{{ $notice->title }}</p>
                                <div class="flex items-center gap-2">
                                    @if ($notice->is_emergency) <x-ui.badge variant="danger">Emergency</x-ui.badge> @endif
                                    <x-ui.badge variant="primary">{{ ucfirst($notice->status) }}</x-ui.badge>
                                </div>
                            </div>
                            <p class="mt-1 text-[var(--text-muted)]">{{ $notice->body }}</p>
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--surface-border)] pt-2">
                                <span>Total: <strong>{{ $del->count() }}</strong> &bull; Delivered: <strong class="text-emerald-600">{{ $delivered }}</strong> &bull; Failed: <strong class="text-red-600">{{ $failed }}</strong></span>
                                @if ($failed > 0)
                                    <x-ui.button size="sm" variant="accent" wire:click="retryFailedNotice({{ $notice->id }})">Retry Failed</x-ui.button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-ui.empty-state title="No notices broadcast yet" />
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'simulator')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Phone Chat Preview ({{ strtoupper($school->whatsapp_driver ?: 'LOG') }} Driver)" class="lg:col-span-5">
                <div class="mx-auto max-w-sm overflow-hidden rounded-3xl border-4 border-slate-800 bg-[#ECE5DD] shadow-xl">
                    <div class="flex items-center justify-between bg-[#075E54] px-4 py-3 text-white">
                        <div>
                            <p class="text-xs font-bold">{{ $school->name }}</p>
                            <p class="text-[10px] text-emerald-200">WhatsApp Business Simulator</p>
                        </div>
                        <span class="rounded-full bg-emerald-400/20 px-2 py-0.5 text-[10px] font-semibold">Verified</span>
                    </div>
                    <div class="h-80 space-y-2.5 overflow-y-auto p-3.5 text-xs">
                        @forelse ($messages->take(12)->reverse() as $m)
                            <div class="flex {{ $m->direction === 'inbound' ? 'justify-start' : 'justify-end' }}">
                                <div class="max-w-[85%] rounded-2xl px-3 py-2 shadow-xs {{ $m->direction === 'inbound' ? 'bg-white text-slate-900' : 'bg-[#DCF8C6] text-slate-900' }}">
                                    <p class="text-[10px] font-bold text-slate-500">{{ $m->direction === 'inbound' ? ($m->recipient_name ?? 'Parent') : 'SchoolOS' }}</p>
                                    <p class="mt-0.5 whitespace-pre-line">{{ $m->rendered_body }}</p>
                                    <p class="mt-1 text-right text-[10px] text-slate-500">
                                        {{ $m->created_at?->format('H:i') }} &bull; {{ strtoupper($m->status->value) }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="py-20 text-center text-slate-500">Send a test message or trigger an admission/fee action to preview live bubbles.</p>
                        @endforelse
                    </div>
                </div>

                <form wire:submit="sendSimulatorTest" class="mt-4 space-y-2.5">
                    <x-ui.input label="Test Parent Mobile" name="simPhone" wire:model="simPhone" required />
                    <x-ui.input label="Message Body" name="simMessage" wire:model="simMessage" required />
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit" size="sm">Send Demo Bubble</x-ui.button>
                        <x-ui.button type="button" size="sm" variant="danger" wire:click="simulateOptOut('STOP')">Simulate STOP</x-ui.button>
                        <x-ui.button type="button" size="sm" variant="secondary" wire:click="simulateOptOut('START')">Simulate START</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="WhatsApp Queue &amp; Delivery Log" class="lg:col-span-7">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                        <thead class="font-semibold uppercase text-[var(--text-muted)]">
                            <tr><th class="py-2 pr-3">Recipient</th><th class="py-2 pr-3">Event</th><th class="py-2 pr-3">Driver</th><th class="py-2">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--surface-border)]">
                            @foreach ($messages as $m)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <span class="font-semibold">{{ $m->recipient_name ?? 'Parent' }}</span>
                                        <span class="block text-[10px] text-[var(--text-muted)]">{{ $m->recipient_phone }}</span>
                                    </td>
                                    <td class="py-2.5 pr-3">{{ $m->rule_event_key ?: $m->direction }}</td>
                                    <td class="py-2.5 pr-3 uppercase">{{ $m->driver }}</td>
                                    <td class="py-2.5">
                                        <x-ui.badge :variant="$m->status === \App\Enums\WhatsAppMessageStatus::Failed || $m->status === \App\Enums\WhatsAppMessageStatus::OptedOut ? 'danger' : 'success'">
                                            {{ strtoupper($m->status->value) }}
                                        </x-ui.badge>
                                        @if ($m->error_message)
                                            <span class="block text-[10px] text-red-600">{{ $m->error_message }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>
    @elseif ($tab === 'rules')
        <x-ui.card title="Per-School Automation Event Toggles" subtitle="Enable or pause automated WhatsApp workflows independently for {{ $school->name }}.">
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($rules as $rule)
                    <div class="flex items-center justify-between rounded-xl border border-[var(--surface-border)] p-4">
                        <div>
                            <p class="text-sm font-bold text-[var(--text-primary)]">{{ str($rule->event_key)->replace('_', ' ')->title() }}</p>
                            <p class="text-xs text-[var(--text-muted)]">Template: {{ $rule->template?->meta_template_name ?? $rule->event_key }}</p>
                        </div>
                        <x-ui.button size="sm" :variant="$rule->is_enabled ? 'primary' : 'secondary'" wire:click="toggleRule({{ $rule->id }})">
                            {{ $rule->is_enabled ? 'Enabled' : 'Paused' }}
                        </x-ui.button>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card title="Approved Message Templates (EN / HI)" class="lg:col-span-7">
                <div class="space-y-3 text-xs">
                    @foreach ($templates as $tpl)
                        <div class="rounded-xl border border-[var(--surface-border)] p-4">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-sm">{{ $tpl->name }}</span>
                                <x-ui.button size="sm" variant="secondary" wire:click="editTemplate({{ $tpl->id }})">Edit Copy</x-ui.button>
                            </div>
                            <p class="mt-2"><strong>EN:</strong> {{ $tpl->body_en }}</p>
                            @if ($tpl->body_hi)
                                <p class="mt-1 text-[var(--text-muted)]"><strong>HI:</strong> {{ $tpl->body_hi }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
            <x-ui.card title="Edit Selected Template" class="lg:col-span-5">
                @if ($editingTemplateId)
                    <form wire:submit="saveTemplate" class="space-y-3">
                        <x-ui.input label="Meta Approved Template Name" name="tplMetaName" wire:model="tplMetaName" />
                        <div>
                            <label class="mb-1 block text-xs font-semibold">English Body</label>
                            <textarea wire:model="tplBodyEn" rows="4" required class="w-full rounded-xl border border-[var(--surface-border)] p-2.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Hindi Body (Optional)</label>
                            <textarea wire:model="tplBodyHi" rows="4" class="w-full rounded-xl border border-[var(--surface-border)] p-2.5 text-xs"></textarea>
                        </div>
                        <x-ui.button type="submit" class="w-full">Save Template</x-ui.button>
                    </form>
                @else
                    <x-ui.empty-state title="Select a template to customize EN / HI wording" />
                @endif
            </x-ui.card>
        </div>
    @endif
</div>

