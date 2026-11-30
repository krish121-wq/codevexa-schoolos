<?php

use App\Models\Plan;
use App\Models\User;
use App\Services\FileStorageService;
use App\Services\SchoolProvisioner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'starter']);
});

it('emits required HTTP security headers on responses', function (): void {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy');
});

it('authenticates users by role and throttles repeated failed login attempts', function (): void {
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'sa@codevexa.in',
        'password' => Hash::make('StrongPass@1'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'sa@codevexa.in',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => 'sa@codevexa.in',
        'password' => 'StrongPass@1',
    ])->assertSessionHasErrors('email');

    // Clear throttle and verify valid login redirects to Super Admin
    $this->app['cache']->flush();

    $this->post('/login', [
        'email' => 'sa@codevexa.in',
        'password' => 'StrongPass@1',
    ])->assertRedirect(route('super-admin.dashboard'));

    $this->assertAuthenticatedAs($superAdmin);
});

it('enforces TOTP two-factor authentication when enabled on an admin account', function (): void {
    $user = User::factory()->superAdmin()->create([
        'email' => '2fa@codevexa.in',
        'password' => Hash::make('Secret@123'),
    ]);

    $this->actingAs($user)->get(route('two-factor.settings'))->assertOk();
    $secret = session('2fa_pending_secret');
    expect($secret)->not->toBeEmpty();

    $google2fa = new Google2FA;
    $otp = $google2fa->getCurrentOtp($secret);

    $this->actingAs($user)->post(route('two-factor.enable'), ['code' => $otp])
        ->assertSessionHas('status');

    $user->refresh();
    expect($user->hasTwoFactorEnabled())->toBeTrue();

    // Fresh login without verified 2FA session must redirect to 2FA challenge
    auth()->logout();
    session()->flush();

    $this->post('/login', [
        'email' => '2fa@codevexa.in',
        'password' => 'Secret@123',
    ])->assertRedirect(route('two-factor.challenge'));

    $this->get(route('super-admin.dashboard'))
        ->assertRedirect(route('two-factor.challenge'));

    // Invalid code rejected
    $this->post(route('two-factor.verify'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    // Valid TOTP code grants access
    $validCode = $google2fa->getCurrentOtp((string) $user->two_factor_secret);
    $this->post(route('two-factor.verify'), ['code' => $validCode])
        ->assertRedirect(route('super-admin.dashboard'));

    $this->get(route('super-admin.dashboard'))->assertOk();
});

it('stores private files outside public path, blocks dangerous uploads, and enforces signed URL + tenant policy', function (): void {
    Storage::fake('local');

    $provisioner = app(SchoolProvisioner::class);
    $pA = $provisioner->provision(
        ['name' => 'School A', 'slug' => 'school-a', 'admission_prefix' => 'SCA'],
        ['name' => 'Admin A', 'email' => 'admina@a.test', 'password' => 'Secret@123']
    );
    $pB = $provisioner->provision(
        ['name' => 'School B', 'slug' => 'school-b', 'admission_prefix' => 'SCB'],
        ['name' => 'Admin B', 'email' => 'adminb@b.test', 'password' => 'Secret@123']
    );

    $service = app(FileStorageService::class);

    // Executable PHP upload rejected
    $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
    expect(fn () => $service->store($badFile, 'documents', schoolId: $pA['school']->id))
        ->toThrow(InvalidArgumentException::class);

    // Valid PDF upload stored outside public path
    $pdf = UploadedFile::fake()->create('birth-certificate.pdf', 50, 'application/pdf');
    $stored = $service->store($pdf, 'documents', schoolId: $pA['school']->id);

    Storage::disk('local')->assertExists($stored->path);
    $signedUrl = $service->signedUrl($stored);

    // Unsigned URL rejected
    $this->actingAs($pA['admin'])
        ->get(route('files.signed', ['file' => $stored->id]))
        ->assertForbidden();

    // Cross-tenant access to signed URL rejected
    $this->actingAs($pB['admin'])
        ->get($signedUrl)
        ->assertForbidden();

    // Authorized tenant user succeeds
    $this->actingAs($pA['admin'])
        ->get($signedUrl)
        ->assertOk();
});
