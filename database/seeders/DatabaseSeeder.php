<?php

namespace Database\Seeders;

use App\Services\PermissionCatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PermissionCatalog::seedPermissions();
        $this->call(PlanSeeder::class);

        if (config('schoolos.demo_mode') || app()->environment('local')) {
            $this->call(PhaseOneDemoSeeder::class);
            $this->call(DemoSchoolSeeder::class);
        }
    }
}
