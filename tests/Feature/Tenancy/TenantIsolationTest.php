<?php

use App\Enums\SchoolStatus;
use App\Jobs\Middleware\RestoreTenantContext;
use App\Models\Plan;
use App\Models\PrivateFile;
use App\Models\School;
use App\Models\SchoolModule;
use App\Models\User;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'growth']);
});

it('enforces strict model-level tenant isolation between school A and school B', function (): void {
    $provisioner = app(SchoolProvisioner::class);

    $schoolA = $provisioner->provision(
        ['name' => 'Alpha School', 'slug' => 'alpha', 'admission_prefix' => 'ALP'],
        ['name' => 'Admin A', 'email' => 'a@alpha.test', 'password' => 'Secret@123']
    )['school'];

    $schoolB = $provisioner->provision(
        ['name' => 'Beta School', 'slug' => 'beta', 'admission_prefix' => 'BET'],
        ['name' => 'Admin B', 'email' => 'b@beta.test', 'password' => 'Secret@123']
    )['school'];

    $tenant = app(TenantContext::class);

    // Without active tenant, queries fail closed
    $tenant->clear();
    expect(SchoolModule::query()->count())->toBe(0);

    expect(fn () => SchoolModule::query()->create(['module_key' => 'fees', 'is_enabled' => true]))
        ->toThrow(RuntimeException::class);

    // Create private files scoped to each school
    $tenant->runAs($schoolA, function (): void {
        PrivateFile::query()->create([
            'disk' => 'local',
            'path' => 'schools/1/docs/a.pdf',
            'original_name' => 'a.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
        ]);
    });

    $tenant->runAs($schoolB, function (): void {
        PrivateFile::query()->create([
            'disk' => 'local',
            'path' => 'schools/2/docs/b.pdf',
            'original_name' => 'b.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 200,
        ]);
    });

    $tenant->runAs($schoolA, function () use ($schoolA): void {
        $files = PrivateFile::query()->get();
        expect($files)->toHaveCount(1)
            ->and($files->first()->school_id)->toBe($schoolA->id)
            ->and($files->first()->original_name)->toBe('a.pdf');
    });

    $tenant->runAs($schoolB, function () use ($schoolB): void {
        $files = PrivateFile::query()->get();
        expect($files)->toHaveCount(1)
            ->and($files->first()->school_id)->toBe($schoolB->id)
            ->and($files->first()->original_name)->toBe('b.pdf');
    });
});

it('blocks authenticated user of school A from accessing school B subdomain or custom domain', function (): void {
    $provisioner = app(SchoolProvisioner::class);

    $provisionedA = $provisioner->provision(
        ['name' => 'Alpha School', 'slug' => 'alpha', 'admission_prefix' => 'ALP'],
        ['name' => 'Admin A', 'email' => 'a@alpha.test', 'password' => 'Secret@123']
    );
    $provisioner->provision(
        ['name' => 'Beta School', 'slug' => 'beta', 'custom_domain' => 'portal.betaschool.in', 'admission_prefix' => 'BET'],
        ['name' => 'Admin B', 'email' => 'b@beta.test', 'password' => 'Secret@123']
    );

    /** @var User $adminA */
    $adminA = $provisionedA['admin'];

    $this->actingAs($adminA)
        ->get('http://beta.schoolos.local/admin')
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('http://portal.betaschool.in/admin')
        ->assertForbidden();

    $this->actingAs($adminA)
        ->get('http://alpha.schoolos.local/admin')
        ->assertOk()
        ->assertSee('Alpha School');
});

it('resolves custom domain and renders suspended school page when suspended', function (): void {
    $school = School::factory()->create([
        'name' => 'Lotus Valley',
        'slug' => 'lotus',
        'custom_domain' => 'www.lotusvalley.edu.in',
        'primary_color' => '#123456',
        'status' => SchoolStatus::Active,
    ]);

    $this->get('http://www.lotusvalley.edu.in/')
        ->assertOk()
        ->assertSee('Lotus Valley')
        ->assertSee('#123456');

    $school->update([
        'status' => SchoolStatus::Suspended,
        'suspension_reason' => 'Invoice unpaid',
    ]);

    $this->get('http://www.lotusvalley.edu.in/')
        ->assertStatus(503)
        ->assertSee('Invoice unpaid');
});

it('restores tenant context inside queued jobs via RestoreTenantContext middleware', function (): void {
    $school = School::factory()->create(['slug' => 'queue-school']);
    $job = new class($school->id)
    {
        public function __construct(public int $schoolId) {}
    };

    $resolvedId = null;
    (new RestoreTenantContext)->handle($job, function () use (&$resolvedId): void {
        $resolvedId = app(TenantContext::class)->id();
    });

    expect($resolvedId)->toBe($school->id);
});
