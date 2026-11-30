<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\School;
use App\Services\AuditService;
use App\Services\FileStorageService;
use App\Services\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.admin')]
#[Title('School Settings')]
class SchoolSettingsManager extends Component
{
    use WithFileUploads;

    public string $tab = 'profile';

    // Profile & Branding
    public string $name = '';

    public string $tagline = '';

    public string $admission_prefix = 'SCH';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $state = '';

    public string $pincode = '';

    public string $primary_color = '#0B7C8F';

    public string $accent_color = '#F5A524';

    public ?TemporaryUploadedFile $logo = null;

    // Academics & Attendance
    public string $timezone = 'Asia/Kolkata';

    public string $default_locale = 'en';

    public string $academic_year_label = '2026-27';

    public string $attendance_cutoff_time = '10:00';

    public int $attendance_edit_window_minutes = 120;

    public int $data_retention_days = 1095;

    // Integrations (never pre-fill encrypted secrets into public Livewire snapshot)
    public string $whatsapp_driver = 'log';

    public string $whatsapp_phone_number_id = '';

    public string $whatsapp_business_account_id = '';

    public string $whatsapp_access_token = '';

    public string $whatsapp_app_secret = '';

    public string $whatsapp_verify_token = '';

    public string $razorpay_key_id = '';

    public string $razorpay_key_secret = '';

    public string $razorpay_webhook_secret = '';

    // Custom Role Builder
    public ?int $editingRoleId = null;

    public string $roleName = '';

    /** @var list<string> */
    public array $rolePermissions = [];

    public function mount(TenantContext $tenant): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->can('settings.manage') || $user->can('roles.manage')), 403);

        $school = $tenant->school();
        abort_if($school === null, 404);

        if (! $user->can('settings.manage') && $user->can('roles.manage')) {
            $this->tab = 'roles';
        }

        $this->fillFromSchool($school);
    }

    public function saveProfile(TenantContext $tenant, FileStorageService $files, AuditService $audit): void
    {
        $school = $this->authorizeSchoolUpdate($tenant);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'admission_prefix' => ['required', 'string', 'min:2', 'max:12', 'alpha_num'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        if ($this->logo !== null) {
            $storedLogo = $files->store(
                file: $this->logo,
                directory: 'public-media/branding',
                owner: $school,
                schoolId: $school->id,
                allowedMimes: ['image/png', 'image/jpeg', 'image/webp']
            );
            $school->logo_path = $storedLogo->id;
            $this->logo = null;
        }

        $school->fill([
            'name' => $validated['name'],
            'tagline' => $validated['tagline'],
            'admission_prefix' => strtoupper($validated['admission_prefix']),
            'email' => $validated['email'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'state' => $validated['state'],
            'pincode' => $validated['pincode'],
            'primary_color' => $validated['primary_color'],
            'accent_color' => $validated['accent_color'],
        ]);
        $school->setPhone($validated['phone']);
        $school->save();

        $audit->log('school.profile_updated', $school, schoolId: $school->id);
        $this->dispatch('notify', message: __('School branding & profile updated.'), type: 'success');
    }

    public function saveAcademics(TenantContext $tenant, AuditService $audit): void
    {
        $school = $this->authorizeSchoolUpdate($tenant);

        $validated = $this->validate([
            'timezone' => ['required', 'timezone'],
            'default_locale' => ['required', 'in:en,hi'],
            'academic_year_label' => ['required', 'string', 'max:32'],
            'attendance_cutoff_time' => ['required', 'date_format:H:i'],
            'attendance_edit_window_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'data_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
        ]);

        $school->update($validated);
        $audit->log('school.academics_updated', $school, newValues: $validated, schoolId: $school->id);
        $this->dispatch('notify', message: __('Academic & attendance policies saved.'), type: 'success');
    }

    public function saveIntegrations(TenantContext $tenant, AuditService $audit): void
    {
        $school = $this->authorizeSchoolUpdate($tenant);

        $validated = $this->validate([
            'whatsapp_driver' => ['required', 'in:log,cloud'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_business_account_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:500'],
            'whatsapp_app_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:255'],
            'razorpay_key_id' => ['nullable', 'string', 'max:120'],
            'razorpay_key_secret' => ['nullable', 'string', 'max:255'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        $updates = [
            'whatsapp_driver' => $validated['whatsapp_driver'],
            'whatsapp_phone_number_id' => $validated['whatsapp_phone_number_id'],
            'whatsapp_business_account_id' => $validated['whatsapp_business_account_id'],
            'razorpay_key_id' => $validated['razorpay_key_id'],
        ];

        foreach (['whatsapp_access_token', 'whatsapp_app_secret', 'whatsapp_verify_token', 'razorpay_key_secret', 'razorpay_webhook_secret'] as $secretKey) {
            if (! empty($validated[$secretKey])) {
                $updates[$secretKey] = $validated[$secretKey];
            }
        }

        $school->update($updates);

        $this->reset([
            'whatsapp_access_token',
            'whatsapp_app_secret',
            'whatsapp_verify_token',
            'razorpay_key_secret',
            'razorpay_webhook_secret',
        ]);

        $audit->log('school.integrations_updated', $school, newValues: ['whatsapp_driver' => $updates['whatsapp_driver']], schoolId: $school->id);
        $this->dispatch('notify', message: __('Encrypted integration credentials saved.'), type: 'success');
    }

    public function editRole(int $roleId, TenantContext $tenant): void
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        $role = Role::query()->forSchool($school->id)->findOrFail($roleId);
        Gate::authorize('update', $role);

        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->rolePermissions = $role->permissions()->pluck('name')->all();
    }

    public function saveRole(TenantContext $tenant, AuditService $audit): void
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        if ($this->editingRoleId !== null) {
            $role = Role::query()->forSchool($school->id)->findOrFail($this->editingRoleId);
            Gate::authorize('update', $role);
        } else {
            Gate::authorize('create', Role::class);
            $role = null;
        }

        $validated = $this->validate([
            'roleName' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('roles', 'name')
                    ->where('school_id', $school->id)
                    ->where('guard_name', 'web')
                    ->ignore($this->editingRoleId),
            ],
            'rolePermissions' => ['required', 'array', 'min:1'],
            'rolePermissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);

        if ($role === null) {
            $role = Role::query()->create([
                'school_id' => $school->id,
                'name' => $validated['roleName'],
                'label' => $validated['roleName'],
                'guard_name' => 'web',
                'is_system' => false,
            ]);
        } else {
            if (! $role->is_system) {
                $role->update([
                    'name' => $validated['roleName'],
                    'label' => $validated['roleName'],
                ]);
            }
        }

        $role->syncPermissions($validated['rolePermissions']);
        $registrar->forgetCachedPermissions();

        $audit->log('role.saved', $role, newValues: ['name' => $role->name, 'permissions' => $validated['rolePermissions']], schoolId: $school->id);

        $this->reset(['editingRoleId', 'roleName', 'rolePermissions']);
        $this->dispatch('notify', message: __('Role & permissions updated.'), type: 'success');
    }

    public function deleteRole(int $roleId, TenantContext $tenant, AuditService $audit): void
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        $role = Role::query()->forSchool($school->id)->findOrFail($roleId);
        Gate::authorize('delete', $role);

        $roleName = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $audit->log('role.deleted', metadata: ['role_name' => $roleName], schoolId: $school->id);
        $this->dispatch('notify', message: __('Custom role removed.'), type: 'warning');
    }

    public function render(TenantContext $tenant): View
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        return view('livewire.admin.school-settings-manager', [
            'school' => $school,
            'roles' => Role::query()->forSchool($school->id)->with('permissions')->orderByDesc('is_system')->orderBy('name')->get(),
            'permissionGroups' => PermissionCatalog::grouped(),
            'auditLogs' => AuditLog::query()->with('actor:id,name', 'impersonator:id,name')->where('school_id', $school->id)->latest('created_at')->take(25)->get(),
        ]);
    }

    private function authorizeSchoolUpdate(TenantContext $tenant): School
    {
        $school = $tenant->school();
        abort_if($school === null, 404);
        Gate::authorize('update', $school);

        return $school;
    }

    private function fillFromSchool(School $school): void
    {
        $this->name = $school->name;
        $this->tagline = (string) ($school->tagline ?? '');
        $this->admission_prefix = $school->admission_prefix;
        $this->email = (string) ($school->email ?? '');
        $this->phone = (string) ($school->phone ?? '');
        $this->address = (string) ($school->address ?? '');
        $this->city = (string) ($school->city ?? '');
        $this->state = (string) ($school->state ?? '');
        $this->pincode = (string) ($school->pincode ?? '');
        $this->primary_color = $school->primary_color ?: '#0B7C8F';
        $this->accent_color = $school->accent_color ?: '#F5A524';
        $this->timezone = $school->timezone ?: 'Asia/Kolkata';
        $this->default_locale = $school->default_locale ?: 'en';
        $this->academic_year_label = $school->academic_year_label ?: '2026-27';
        $this->attendance_cutoff_time = $school->attendance_cutoff_time ?: '10:00';
        $this->attendance_edit_window_minutes = (int) ($school->attendance_edit_window_minutes ?? 120);
        $this->data_retention_days = (int) ($school->data_retention_days ?? 1095);
        $this->whatsapp_driver = $school->whatsapp_driver ?: 'log';
        $this->whatsapp_phone_number_id = (string) ($school->whatsapp_phone_number_id ?? '');
        $this->whatsapp_business_account_id = (string) ($school->whatsapp_business_account_id ?? '');
        $this->razorpay_key_id = (string) ($school->razorpay_key_id ?? '');
    }
}
