<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-[var(--text-primary)]">School Settings &amp; Governance</h1>
        <p class="text-sm text-[var(--text-muted)]">Customize white-label branding, attendance rules, encrypted gateway keys, custom roles, and audit logs.</p>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-[var(--surface-border)] pb-3">
        @can('settings.manage')
            <button type="button" wire:click="$set('tab', 'profile')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'profile' ? 'btn-brand' : 'bg-[var(--surface-card)] border border-[var(--surface-border)] text-[var(--text-primary)]' }}">Branding &amp; Profile</button>
            <button type="button" wire:click="$set('tab', 'academics')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'academics' ? 'btn-brand' : 'bg-[var(--surface-card)] border border-[var(--surface-border)] text-[var(--text-primary)]' }}">Academics &amp; DPDP</button>
            <button type="button" wire:click="$set('tab', 'integrations')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'integrations' ? 'btn-brand' : 'bg-[var(--surface-card)] border border-[var(--surface-border)] text-[var(--text-primary)]' }}">WhatsApp &amp; Razorpay</button>
        @endcan
        @can('roles.manage')
            <button type="button" wire:click="$set('tab', 'roles')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'roles' ? 'btn-brand' : 'bg-[var(--surface-card)] border border-[var(--surface-border)] text-[var(--text-primary)]' }}">Roles &amp; Custom Permissions</button>
        @endcan
        @can('settings.manage')
            <button type="button" wire:click="$set('tab', 'audit')" class="min-h-[40px] rounded-xl px-4 text-xs font-semibold cursor-pointer {{ $tab === 'audit' ? 'btn-brand' : 'bg-[var(--surface-card)] border border-[var(--surface-border)] text-[var(--text-primary)]' }}">Audit Log</button>
        @endcan
    </div>

    @if ($tab === 'profile')
        <x-ui.card title="School Identity &amp; White-Label Theme">
            <form wire:submit="saveProfile" class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="School Name" name="name" wire:model="name" required />
                <x-ui.input label="Tagline" name="tagline" wire:model="tagline" />
                <x-ui.input label="Admission Prefix (e.g. GVS)" name="admission_prefix" wire:model="admission_prefix" required />
                <x-ui.input label="Official Email" name="email" type="email" wire:model="email" />
                <x-ui.input label="Phone (Encrypted at Rest)" name="phone" wire:model="phone" />
                <x-ui.input label="City" name="city" wire:model="city" />
                <x-ui.input label="State" name="state" wire:model="state" />
                <x-ui.input label="Pincode" name="pincode" wire:model="pincode" />
                <div class="sm:col-span-2">
                    <x-ui.input label="Full Address" name="address" wire:model="address" />
                </div>
                <x-ui.input label="Primary Theme Color" name="primary_color" type="color" wire:model="primary_color" />
                <x-ui.input label="Accent Color" name="accent_color" type="color" wire:model="accent_color" />
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">School Logo (PNG/JPG/WEBP, stored privately)</label>
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="text-xs text-[var(--text-muted)]">
                    @error('logo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <x-ui.button type="submit">Save Branding</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($tab === 'academics')
        <x-ui.card title="Academic Session, Attendance &amp; DPDP Retention">
            <form wire:submit="saveAcademics" class="grid gap-4 sm:grid-cols-2">
                <x-ui.input label="Academic Year Label" name="academic_year_label" wire:model="academic_year_label" required />
                <x-ui.input label="Timezone" name="timezone" wire:model="timezone" required />
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">Default UI Language</label>
                    <select wire:model="default_locale" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        <option value="en">English (en)</option>
                        <option value="hi">Hindi (hi)</option>
                    </select>
                </div>
                <x-ui.input label="Attendance Cut-off Time (HH:MM)" name="attendance_cutoff_time" wire:model="attendance_cutoff_time" required />
                <x-ui.input label="Attendance Edit Window (Minutes)" name="attendance_edit_window_minutes" type="number" wire:model="attendance_edit_window_minutes" required />
                <x-ui.input label="DPDP Data Retention (Days)" name="data_retention_days" type="number" wire:model="data_retention_days" required />
                <div class="sm:col-span-2 flex justify-end">
                    <x-ui.button type="submit">Save Policies</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($tab === 'integrations')
        <x-ui.card title="Encrypted WhatsApp &amp; Razorpay Keys" subtitle="Secrets are encrypted with AES-256-GCM at rest and never sent back to the browser.">
            <form wire:submit="saveIntegrations" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--text-primary)]">WhatsApp Driver</label>
                    <select wire:model="whatsapp_driver" class="min-h-[44px] w-full rounded-xl border border-[var(--surface-border)] bg-[var(--surface-card)] px-3 text-sm">
                        <option value="log">Log / Demo Simulator</option>
                        <option value="cloud">Meta WhatsApp Cloud API</option>
                    </select>
                </div>
                <x-ui.input label="WhatsApp Phone Number ID" name="whatsapp_phone_number_id" wire:model="whatsapp_phone_number_id" />
                <x-ui.input label="WhatsApp WABA ID" name="whatsapp_business_account_id" wire:model="whatsapp_business_account_id" />
                <x-ui.input label="WhatsApp Access Token {{ $school->whatsapp_access_token ? '(Configured)' : '' }}" name="whatsapp_access_token" type="password" wire:model="whatsapp_access_token" placeholder="Leave blank to keep existing" />
                <x-ui.input label="WhatsApp App Secret {{ $school->whatsapp_app_secret ? '(Configured)' : '' }}" name="whatsapp_app_secret" type="password" wire:model="whatsapp_app_secret" placeholder="Leave blank to keep existing" />
                <x-ui.input label="WhatsApp Verify Token {{ $school->whatsapp_verify_token ? '(Configured)' : '' }}" name="whatsapp_verify_token" type="password" wire:model="whatsapp_verify_token" placeholder="Leave blank to keep existing" />

                <div class="sm:col-span-2 border-t border-[var(--surface-border)] pt-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)]">Razorpay Credentials</p>
                </div>
                <x-ui.input label="Razorpay Key ID" name="razorpay_key_id" wire:model="razorpay_key_id" />
                <x-ui.input label="Razorpay Key Secret {{ $school->razorpay_key_secret ? '(Configured)' : '' }}" name="razorpay_key_secret" type="password" wire:model="razorpay_key_secret" placeholder="Leave blank to keep existing" />
                <div class="sm:col-span-2">
                    <x-ui.input label="Razorpay Webhook Secret {{ $school->razorpay_webhook_secret ? '(Configured)' : '' }}" name="razorpay_webhook_secret" type="password" wire:model="razorpay_webhook_secret" placeholder="Leave blank to keep existing" />
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <x-ui.button type="submit">Save Encrypted Keys</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($tab === 'roles')
        <div class="grid gap-6 lg:grid-cols-12">
            <x-ui.card :title="$editingRoleId ? 'Edit Role Permissions' : 'Create Custom Role'" class="lg:col-span-5">
                <form wire:submit="saveRole" class="space-y-4">
                    <x-ui.input label="Role Name" name="roleName" wire:model="roleName" required placeholder="e.g. Exam Coordinator" />
                    <div class="max-h-96 space-y-3 overflow-y-auto pr-1">
                        @foreach ($permissionGroups as $module => $perms)
                            <div class="rounded-xl border border-[var(--surface-border)] p-3">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-[var(--brand-primary)]">{{ $module }}</p>
                                <div class="space-y-1.5">
                                    @foreach ($perms as $perm)
                                        <label class="flex items-center gap-2 text-xs text-[var(--text-primary)]">
                                            <input type="checkbox" value="{{ $perm['name'] }}" wire:model="rolePermissions">
                                            <span>{{ $perm['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-ui.button type="submit" class="w-full">{{ $editingRoleId ? 'Update Role' : 'Create Custom Role' }}</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="School Roles" class="lg:col-span-7">
                <div class="space-y-3">
                    @foreach ($roles as $role)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--surface-border)] p-4">
                            <div>
                                <p class="text-sm font-bold text-[var(--text-primary)]">
                                    {{ $role->name }}
                                    @if ($role->is_system)
                                        <x-ui.badge variant="neutral" class="ml-1">System</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="primary" class="ml-1">Custom</x-ui.badge>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-[var(--text-muted)]">{{ $role->permissions->count() }} permissions granted</p>
                            </div>
                            <div class="flex gap-2">
                                <x-ui.button size="sm" variant="secondary" wire:click="editRole({{ $role->id }})">Permissions</x-ui.button>
                                @if (! $role->is_system)
                                    <x-ui.button size="sm" variant="danger" wire:click="deleteRole({{ $role->id }})">Delete</x-ui.button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    @else
        <x-ui.card title="School Audit Log" subtitle="Immutable trail of sensitive configuration, role, and data changes.">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--surface-border)] text-left text-xs">
                    <thead class="font-semibold uppercase text-[var(--text-muted)]">
                        <tr>
                            <th class="py-2.5 pr-4">When</th>
                            <th class="py-2.5 pr-4">Event</th>
                            <th class="py-2.5 pr-4">Actor</th>
                            <th class="py-2.5">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--surface-border)]">
                        @foreach ($auditLogs as $log)
                            <tr>
                                <td class="py-2.5 pr-4 text-[var(--text-muted)]">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td class="py-2.5 pr-4 font-semibold text-[var(--text-primary)]">{{ $log->event }}</td>
                                <td class="py-2.5 pr-4 text-[var(--text-primary)]">
                                    {{ $log->actor?->name ?? 'System' }}
                                    @if ($log->impersonator)
                                        <span class="text-amber-600">(Impersonated by {{ $log->impersonator->name }})</span>
                                    @endif
                                </td>
                                <td class="py-2.5 text-[var(--text-muted)]">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>

