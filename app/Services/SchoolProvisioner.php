<?php

namespace App\Services;

use App\Enums\SchoolStatus;
use App\Enums\SystemRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolModule;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class SchoolProvisioner
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * @param  array<string, mixed>  $schoolData
     * @param  array<string, mixed>  $adminData
     * @param  list<string>|null  $enabledModules
     * @return array{school: School, admin: User}
     */
    public function provision(array $schoolData, array $adminData, ?array $enabledModules = null): array
    {
        return DB::transaction(function () use ($schoolData, $adminData, $enabledModules): array {
            $plan = isset($schoolData['plan_id'])
                ? Plan::query()->find((int) $schoolData['plan_id'])
                : Plan::query()->where('is_active', true)->first();

            /** @var School $school */
            $school = School::query()->create([
                'plan_id' => $plan?->id,
                'name' => $schoolData['name'],
                'slug' => Str::slug((string) $schoolData['slug']),
                'custom_domain' => ! empty($schoolData['custom_domain']) ? $schoolData['custom_domain'] : null,
                'admission_prefix' => strtoupper((string) ($schoolData['admission_prefix'] ?? 'SCH')),
                'tagline' => $schoolData['tagline'] ?? null,
                'email' => $schoolData['email'] ?? null,
                'city' => $schoolData['city'] ?? null,
                'state' => $schoolData['state'] ?? null,
                'primary_color' => $schoolData['primary_color'] ?? config('schoolos.defaults.primary_color'),
                'accent_color' => $schoolData['accent_color'] ?? config('schoolos.defaults.accent_color'),
                'timezone' => $schoolData['timezone'] ?? config('schoolos.defaults.timezone'),
                'default_locale' => $schoolData['default_locale'] ?? config('schoolos.defaults.locale'),
                'academic_year_label' => $schoolData['academic_year_label'] ?? '2026-27',
                'working_days_json' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                'attendance_cutoff_time' => $schoolData['attendance_cutoff_time'] ?? config('schoolos.defaults.attendance_cutoff_time', '10:00'),
                'attendance_edit_window_minutes' => $schoolData['attendance_edit_window_minutes'] ?? config('schoolos.defaults.attendance_edit_window_minutes', 120),
                'fee_reminder_days_json' => [-3, 0, 3, 7],
                'data_retention_days' => $schoolData['data_retention_days'] ?? config('schoolos.defaults.data_retention_days', 1095),
                'whatsapp_driver' => $schoolData['whatsapp_driver'] ?? config('schoolos.whatsapp.default_driver', 'log'),
                'status' => $schoolData['status'] ?? SchoolStatus::Active,
                'is_demo' => (bool) ($schoolData['is_demo'] ?? false),
            ]);
            $school->refresh();

            if (! empty($schoolData['phone'])) {
                $school->setPhone((string) $schoolData['phone']);
                $school->save();
            }

            $allModules = array_keys((array) config('schoolos.modules', []));
            $activeList = $enabledModules ?? ($plan !== null ? $plan->features_json : null) ?? $allModules;

            $this->tenant->runAs($school, function () use ($school, $allModules, $activeList): void {
                foreach ($allModules as $moduleKey) {
                    SchoolModule::query()->updateOrCreate(
                        ['school_id' => $school->id, 'module_key' => $moduleKey],
                        ['is_enabled' => in_array($moduleKey, $activeList, true)]
                    );
                }

                PermissionCatalog::seedSchoolRoles($school);
                WhatsAppService::seedDefaultsForSchool($school);
            });

            /** @var User $admin */
            $admin = User::query()->create([
                'school_id' => $school->id,
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'password' => Hash::make((string) $adminData['password']),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if (! empty($adminData['phone'])) {
                $admin->setPhone((string) $adminData['phone']);
                $admin->save();
            }

            $registrar = app(PermissionRegistrar::class);
            $previousTeam = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($school->id);
            try {
                $admin->assignRole(SystemRole::SchoolAdmin->value);
            } finally {
                $registrar->setPermissionsTeamId($previousTeam);
            }

            $this->audit->log(
                event: 'school.provisioned',
                auditable: $school,
                newValues: ['name' => $school->name, 'slug' => $school->slug, 'plan_id' => $school->plan_id],
                schoolId: $school->id
            );

            return ['school' => $school, 'admin' => $admin];
        });
    }

    public function suspend(School $school, string $reason): void
    {
        $oldStatus = $school->status->value;
        $school->update([
            'status' => SchoolStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ]);

        $this->audit->log(
            event: 'school.suspended',
            auditable: $school,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => SchoolStatus::Suspended->value, 'reason' => $reason],
            schoolId: $school->id
        );
    }

    public function restore(School $school): void
    {
        $oldStatus = $school->status->value;
        $school->update([
            'status' => SchoolStatus::Active,
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);

        $this->audit->log(
            event: 'school.restored',
            auditable: $school,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => SchoolStatus::Active->value],
            schoolId: $school->id
        );
    }

    public function impersonate(User $superAdmin, School $school, string $reason): User
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);

        $targetAdmin = User::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->get()
            ->first(static fn (User $candidate): bool => $candidate->hasRole(SystemRole::SchoolAdmin->value))
            ?? User::query()->where('school_id', $school->id)->where('is_active', true)->firstOrFail();

        $this->audit->log(
            event: 'impersonation.started',
            auditable: $targetAdmin,
            metadata: ['reason' => $reason, 'target_school_slug' => $school->slug],
            schoolId: $school->id
        );

        session([
            'impersonator_id' => $superAdmin->id,
            'impersonator_name' => $superAdmin->name,
            'impersonation_reason' => $reason,
            'tenant_slug' => $school->slug,
            'two_factor_verified' => true,
        ]);

        Auth::login($targetAdmin);
        request()->session()->regenerate();

        return $targetAdmin;
    }

    public function stopImpersonation(): ?User
    {
        $impersonatorId = session('impersonator_id');
        if (! is_numeric($impersonatorId)) {
            return null;
        }

        $superAdmin = User::query()
            ->where('id', (int) $impersonatorId)
            ->where('is_super_admin', true)
            ->firstOrFail();

        $currentSchoolId = auth()->user()?->school_id;

        $this->audit->log(
            event: 'impersonation.ended',
            auditable: auth()->user(),
            schoolId: $currentSchoolId
        );

        session()->forget([
            'impersonator_id',
            'impersonator_name',
            'impersonation_reason',
            'tenant_slug',
        ]);

        Auth::login($superAdmin);
        request()->session()->regenerate();
        session(['two_factor_verified' => true]);

        return $superAdmin;
    }
}
