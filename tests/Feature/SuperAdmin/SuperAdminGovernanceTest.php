<?php

use App\Enums\SchoolStatus;
use App\Livewire\SuperAdmin\SchoolDirectory;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolProvisioner;
use Livewire\Livewire;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'enterprise', 'name' => 'Enterprise']);
});

it('forbids school users from accessing super admin endpoints', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Oakridge', 'slug' => 'oakridge', 'admission_prefix' => 'OAK'],
        ['name' => 'Oak Admin', 'email' => 'admin@oak.test', 'password' => 'Secret@123']
    );

    $this->actingAs($provisioned['admin'])
        ->get(route('super-admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($provisioned['admin'])
        ->get(route('super-admin.schools'))
        ->assertForbidden();
});

it('allows super admin to provision, suspend, restore, and audited-impersonate a school', function (): void {
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'boss@codevexa.in',
    ]);

    $this->actingAs($superAdmin);

    Livewire::test(SchoolDirectory::class)
        ->set('name', 'Riverdale High')
        ->set('slug', 'riverdale')
        ->set('admission_prefix', 'RDH')
        ->set('admin_name', 'Kavita Rao')
        ->set('admin_email', 'principal@riverdale.test')
        ->set('admin_password', 'StrongPass@1')
        ->call('createSchool')
        ->assertHasNoErrors();

    $school = School::query()->where('slug', 'riverdale')->firstOrFail();
    expect($school->name)->toBe('Riverdale High');

    // Suspend & Restore
    Livewire::test(SchoolDirectory::class)
        ->call('confirmSuspend', $school->id)
        ->set('suspensionReason', 'Billing hold verification')
        ->call('suspendSchool')
        ->assertHasNoErrors();

    expect($school->fresh()->status)->toBe(SchoolStatus::Suspended);

    Livewire::test(SchoolDirectory::class)
        ->call('restoreSchool', $school->id);

    expect($school->fresh()->status)->toBe(SchoolStatus::Active);

    // Impersonate with mandatory reason & audit trail
    $this->post(route('super-admin.impersonate.start', ['school' => $school->id]), [
        'reason' => 'Inspecting onboarding branding',
    ])->assertRedirect(route('admin.dashboard'));

    expect(auth()->user()->email)->toBe('principal@riverdale.test')
        ->and(session('impersonator_id'))->toBe($superAdmin->id);

    expect(AuditLog::query()->where('event', 'impersonation.started')->where('school_id', $school->id)->exists())->toBeTrue();

    // Stop impersonation returns to Super Admin
    $this->delete(route('super-admin.impersonate.stop'))
        ->assertRedirect(route('super-admin.dashboard'));

    expect(auth()->user()->id)->toBe($superAdmin->id)
        ->and(AuditLog::query()->where('event', 'impersonation.ended')->exists())->toBeTrue();
});
