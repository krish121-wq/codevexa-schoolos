<?php

namespace Database\Seeders;

use App\Enums\SystemRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use App\Services\PermissionCatalog;
use App\Services\SchoolProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class PhaseOneDemoSeeder extends Seeder
{
    public function run(): void
    {
        PermissionCatalog::seedPermissions();

        /** @var User $superAdmin */
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'superadmin@codevexa.in'],
            [
                'school_id' => null,
                'name' => 'Codevexa Platform Admin',
                'password' => Hash::make('Codevexa@2026'),
                'is_super_admin' => true,
                'super_admin_role' => 'owner',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->setPhone('+919800000001');
        $superAdmin->save();

        $enterprisePlan = Plan::query()->where('slug', 'enterprise')->first();
        $provisioner = app(SchoolProvisioner::class);

        if (! School::query()->where('slug', 'green-valley')->exists()) {
            $provisioned = $provisioner->provision(
                schoolData: [
                    'plan_id' => $enterprisePlan?->id,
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

            $school = $provisioned['school'];
            $this->seedSchoolRoleUsers($school);
        }

        if (! School::query()->where('slug', 'sunrise-academy')->exists()) {
            $growthPlan = Plan::query()->where('slug', 'growth')->first();
            $provisioner->provision(
                schoolData: [
                    'plan_id' => $growthPlan?->id,
                    'name' => 'Sunrise International Academy',
                    'slug' => 'sunrise-academy',
                    'admission_prefix' => 'SIA',
                    'tagline' => 'Excellence Through Innovation',
                    'email' => 'hello@sunriseacademy.edu.in',
                    'phone' => '+919822002200',
                    'city' => 'Jaipur',
                    'state' => 'Rajasthan',
                    'primary_color' => '#1D4ED8',
                    'accent_color' => '#F59E0B',
                    'is_demo' => false,
                ],
                adminData: [
                    'name' => 'Rajesh Verma',
                    'email' => 'principal@sunriseacademy.edu.in',
                    'password' => 'Demo@1234',
                    'phone' => '+919822002201',
                ]
            );
        }
    }

    private function seedSchoolRoleUsers(School $school): void
    {
        $demoUsers = [
            ['name' => 'Anil Kapoor (Accountant)', 'email' => 'accountant@greenvalley.edu.in', 'phone' => '+919811001102', 'role' => SystemRole::Accountant->value],
            ['name' => 'Priya Nair (Teacher)', 'email' => 'teacher@greenvalley.edu.in', 'phone' => '+919811001103', 'role' => SystemRole::Teacher->value],
            ['name' => 'Neha Gupta (Reception)', 'email' => 'reception@greenvalley.edu.in', 'phone' => '+919811001104', 'role' => SystemRole::Receptionist->value],
            ['name' => 'Rohan Malhotra (Parent)', 'email' => 'parent@greenvalley.edu.in', 'phone' => '+919811001105', 'role' => SystemRole::Parent->value],
            ['name' => 'Aarav Malhotra (Student)', 'email' => 'student@greenvalley.edu.in', 'phone' => '+919811001106', 'role' => SystemRole::Student->value],
        ];

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);

        foreach ($demoUsers as $item) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'school_id' => $school->id,
                    'name' => $item['name'],
                    'password' => Hash::make('Demo@1234'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->setPhone($item['phone']);
            $user->save();
            $user->syncRoles([$item['role']]);
        }
    }
}
