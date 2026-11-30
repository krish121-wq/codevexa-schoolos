<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\SchoolStatus;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolModule;
use App\Services\AuditService;
use App\Services\SchoolProvisioner;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.super-admin')]
#[Title('Schools Management')]
class SchoolDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public ?int $editingModulesSchoolId = null;

    public ?int $suspendingSchoolId = null;

    public ?int $impersonatingSchoolId = null;

    // Create school fields
    public string $name = '';

    public string $slug = '';

    public string $custom_domain = '';

    public string $admission_prefix = 'SCH';

    public ?int $plan_id = null;

    public string $city = '';

    public string $state = '';

    public string $primary_color = '#0B7C8F';

    public string $accent_color = '#F5A524';

    public string $admin_name = '';

    public string $admin_email = '';

    public string $admin_password = '';

    /** @var array<string, bool> */
    public array $moduleToggles = [];

    public string $suspensionReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->plan_id = Plan::query()->where('is_active', true)->value('id');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function createSchool(SchoolProvisioner $provisioner): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('schools', 'slug')],
            'custom_domain' => ['nullable', 'string', 'max:191', Rule::unique('schools', 'custom_domain')],
            'admission_prefix' => ['required', 'string', 'min:2', 'max:12', 'alpha_num'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $provisioner->provision(
            schoolData: [
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'custom_domain' => $validated['custom_domain'] ?: null,
                'admission_prefix' => $validated['admission_prefix'],
                'plan_id' => $validated['plan_id'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'primary_color' => $validated['primary_color'],
                'accent_color' => $validated['accent_color'],
            ],
            adminData: [
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
            ]
        );

        $this->reset([
            'showCreateModal', 'name', 'slug', 'custom_domain', 'city', 'state',
            'admin_name', 'admin_email', 'admin_password',
        ]);
        $this->admission_prefix = 'SCH';
        $this->primary_color = '#0B7C8F';
        $this->accent_color = '#F5A524';

        $this->dispatch('notify', message: __('School provisioned successfully!'), type: 'success');
    }

    public function openModuleEditor(int $schoolId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $school = School::query()->findOrFail($schoolId);

        $this->editingModulesSchoolId = $school->id;
        $this->moduleToggles = [];
        foreach (array_keys((array) config('schoolos.modules', [])) as $key) {
            $this->moduleToggles[$key] = $school->hasModule($key);
        }
    }

    public function saveModules(AuditService $audit): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        if ($this->editingModulesSchoolId === null) {
            return;
        }

        $school = School::query()->findOrFail($this->editingModulesSchoolId);
        foreach ($this->moduleToggles as $moduleKey => $enabled) {
            SchoolModule::query()->withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'module_key' => $moduleKey],
                ['is_enabled' => (bool) $enabled]
            );
        }

        $audit->log('school.modules_updated', $school, newValues: $this->moduleToggles, schoolId: $school->id);
        $this->editingModulesSchoolId = null;
        $this->dispatch('notify', message: __('School modules updated.'), type: 'success');
    }

    public function confirmSuspend(int $schoolId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->suspendingSchoolId = $schoolId;
        $this->suspensionReason = '';
    }

    public function suspendSchool(SchoolProvisioner $provisioner): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->validate(['suspensionReason' => ['required', 'string', 'min:5', 'max:255']]);

        $school = School::query()->findOrFail((int) $this->suspendingSchoolId);
        $provisioner->suspend($school, $this->suspensionReason);

        $this->suspendingSchoolId = null;
        $this->suspensionReason = '';
        $this->dispatch('notify', message: __('School suspended.'), type: 'warning');
    }

    public function restoreSchool(int $schoolId, SchoolProvisioner $provisioner): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $school = School::query()->findOrFail($schoolId);
        $provisioner->restore($school);

        $this->dispatch('notify', message: __('School restored to active status.'), type: 'success');
    }

    public function provisionDemoSchool(SchoolProvisioner $provisioner): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        if (School::query()->where('slug', 'green-valley')->exists()) {
            $this->dispatch('notify', message: __('Green Valley demo school already exists.'), type: 'warning');

            return;
        }

        $plan = Plan::query()->where('slug', 'enterprise')->first() ?? Plan::query()->first();

        $provisioner->provision(
            schoolData: [
                'plan_id' => $plan?->id,
                'name' => 'Green Valley Public School',
                'slug' => 'green-valley',
                'admission_prefix' => 'GVS',
                'tagline' => 'Shaping Curious Minds Since 1998',
                'email' => 'office@greenvalley.edu.in',
                'phone' => '+919811001100',
                'city' => 'Lucknow',
                'state' => 'Uttar Pradesh',
                'primary_color' => '#0B7C8F',
                'accent_color' => '#F5A524',
                'is_demo' => true,
            ],
            adminData: [
                'name' => 'Dr. Meera Sharma',
                'email' => 'principal@greenvalley.edu.in',
                'password' => 'Demo@1234',
                'phone' => '+919811001101',
            ]
        );

        $this->dispatch('notify', message: __('Green Valley Demo School created!'), type: 'success');
    }

    public function render(): View
    {
        $schools = School::query()
            ->with('plan')
            ->withCount('users')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('custom_domain', 'like', $term)
                        ->orWhere('city', 'like', $term);
                });
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->paginate(10);

        return view('livewire.super-admin.school-directory', [
            'schools' => $schools,
            'plans' => Plan::query()->where('is_active', true)->get(),
            'allModules' => (array) config('schoolos.modules', []),
            'statuses' => SchoolStatus::cases(),
        ]);
    }
}
