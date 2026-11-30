<?php

use App\Livewire\Portal\PortalWorkspace;
use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\Plan;
use App\Models\PushSubscription;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\WhatsAppMessage;
use App\Services\SchoolProvisioner;
use App\Support\TenantContext;
use Livewire\Livewire;

beforeEach(function (): void {
    Plan::factory()->create(['slug' => 'growth']);
});

it('authenticates parent via WhatsApp OTP, supports multi-child switcher, and blocks admin routes', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'Portal School', 'slug' => 'portal-sch', 'admission_prefix' => 'PTS'],
        ['name' => 'Principal', 'email' => 'p@pts.test', 'password' => 'Secret@123']
    );
    $school = $provisioned['school'];

    $year = AcademicYear::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'label' => '2026-27', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_current' => true,
    ]);
    $class = SchoolClass::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Class 4', 'section' => 'A',
    ]);

    $c1 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'PTS-001', 'full_name' => 'Sibling One', 'status' => 'active',
    ]);
    $c2 = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'PTS-002', 'full_name' => 'Sibling Two', 'status' => 'active',
    ]);
    $stranger = Student::query()->withoutGlobalScopes()->create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id,
        'admission_no' => 'PTS-999', 'full_name' => 'Stranger Child', 'status' => 'active',
    ]);

    foreach ([$c1, $c2] as $child) {
        $g = new Guardian([
            'school_id' => $school->id, 'student_id' => $child->id, 'name' => 'Deepak Parent',
            'relation' => 'father', 'is_primary_contact' => true, 'whatsapp_opt_in' => true,
        ]);
        $g->setPhone('+919877112233');
        $g->save();
    }

    // Request OTP via WhatsApp
    $this->post('http://portal-sch.schoolos.local/portal/login/send-otp', [
        'phone' => '+919877112233',
    ])->assertRedirect();

    $otpMsg = WhatsAppMessage::query()->withoutGlobalScopes()
        ->where('school_id', $school->id)
        ->where('rule_event_key', 'parent_otp')
        ->firstOrFail();

    preg_match('/\b(\d{6})\b/', (string) $otpMsg->rendered_body, $matches);
    $otp = $matches[1] ?? '';
    expect(strlen($otp))->toBe(6);

    // Wrong OTP fails
    $this->post('http://portal-sch.schoolos.local/portal/login/verify-otp', [
        'phone' => '+919877112233',
        'otp' => '000000',
    ])->assertSessionHasErrors('otp');

    // Correct OTP logs in parent
    $this->post('http://portal-sch.schoolos.local/portal/login/verify-otp', [
        'phone' => '+919877112233',
        'otp' => $otp,
    ])->assertRedirect(route('portal.home'));

    $parentUser = auth()->user();
    expect($parentUser)->not->toBeNull();

    // Parent cannot access admin settings or fees
    $this->actingAs($parentUser)->get('http://portal-sch.schoolos.local/admin/settings')->assertForbidden();
    $this->actingAs($parentUser)->get('http://portal-sch.schoolos.local/admin/fees')->assertForbidden();

    // Parent switches cleanly between own siblings and gets 403 on stranger
    app(TenantContext::class)->setSchool($school);
    Livewire::actingAs($parentUser)
        ->test(PortalWorkspace::class)
        ->assertSee('Sibling One')
        ->call('switchChild', $c2->id)
        ->assertSet('activeStudentId', $c2->id)
        ->call('switchChild', $stranger->id)
        ->assertForbidden();
});

it('serves branded PWA manifest, service worker, and push subscription endpoints', function (): void {
    $provisioned = app(SchoolProvisioner::class)->provision(
        ['name' => 'PWA Academy', 'slug' => 'pwa-acad', 'admission_prefix' => 'PWA', 'primary_color' => '#0B7C8F'],
        ['name' => 'Admin', 'email' => 'a@pwa.test', 'password' => 'Secret@123']
    );

    $this->get('http://pwa-acad.schoolos.local/manifest.webmanifest')
        ->assertOk()
        ->assertJsonFragment(['name' => 'PWA Academy', 'theme_color' => '#0B7C8F']);

    $this->get('http://pwa-acad.schoolos.local/sw.js')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/javascript');

    $this->actingAs($provisioned['admin'])
        ->postJson('/api/v1/push-subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/demo-sub-123',
            'public_key' => 'pub123',
            'auth_token' => 'auth123',
        ])
        ->assertOk()
        ->assertJson(['status' => 'subscribed']);

    expect(PushSubscription::query()->withoutGlobalScopes()->where('user_id', $provisioned['admin']->id)->count())->toBe(1);
});
