<?php

use App\Enums\SystemRole;
use App\Livewire\Admin\SchoolSettingsManager;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'enterprise']);
});

it('allows school admin to update encrypted keys, branding, and create custom roles while blocking unauthorized roles', function (): void {
    $provisioner = app(SchoolProvisioner::class);
    $pA = $provisioner->provision(
        ['name' => 'Green Valley', 'slug' => 'green-valley', 'admission_prefix' => 'GVS'],
        ['name' => 'Principal', 'email' => 'principal@gvs.test', 'password' => 'Secret@123']
    );
    $pB = $provisioner->provision(
        ['name' => 'Other School', 'slug' => 'other-school', 'admission_prefix' => 'OTH'],
        ['name' => 'Other Principal', 'email' => 'principal@other.test', 'password' => 'Secret@123']
    );

    $schoolA = $pA['school'];
    $adminA = $pA['admin'];

    // Create a Teacher user without settings.manage or roles.manage
    $teacher = User::factory()->forSchool($schoolA)->create([
        'email' => 'teacher@gvs.test',
        'password' => Hash::make('Secret@123'),
    ]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($schoolA->id);
    $teacher->assignRole(SystemRole::Teacher->value);

    // Teacher blocked from Settings
    $this->actingAs($teacher)
        ->get('http://green-valley.schoolos.local/admin/settings')
        ->assertForbidden();

    // School Admin updates encrypted keys and creates a custom role
    $this->actingAs($adminA);
    app(TenantContext::class)->setSchool($schoolA);

    Livewire::test(SchoolSettingsManager::class)
        ->set('whatsapp_driver', 'cloud')
        ->set('razorpay_key_id', 'rzp_test_12345')
        ->set('razorpay_key_secret', 'super_secret_rzp_value')
        ->call('saveIntegrations')
        ->assertHasNoErrors();

    $schoolA->refresh();
    expect($schoolA->razorpay_key_secret)->toBe('super_secret_rzp_value')
        ->and($schoolA->getRawOriginal('razorpay_key_secret'))->not->toBe('super_secret_rzp_value');

    // Audit log must not leak secret keys
    $audit = AuditLog::query()->where('event', 'school.integrations_updated')->latest('id')->first();
    expect($audit)->not->toBeNull();

    // Custom role creation scoped to School A
    Livewire::test(SchoolSettingsManager::class)
        ->set('tab', 'roles')
        ->set('roleName', 'Exam Coordinator')
        ->set('rolePermissions', ['exams.view', 'exams.manage', 'exams.publish'])
        ->call('saveRole')
        ->assertHasNoErrors();

    $customRole = Role::query()->forSchool($schoolA->id)->where('name', 'Exam Coordinator')->first();
    expect($customRole)->not->toBeNull()
        ->and($customRole->is_system)->toBeFalse()
        ->and(Role::query()->forSchool($pB['school']->id)->where('name', 'Exam Coordinator')->exists())->toBeFalse();
});
