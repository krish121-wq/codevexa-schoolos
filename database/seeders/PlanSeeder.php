<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $allModules = array_keys((array) config('schoolos.modules', []));

        $plans = [
            [
                'name' => 'Starter Campus',
                'slug' => 'starter',
                'description' => 'School website, admissions CRM, attendance & WhatsApp notices for growing schools.',
                'price_monthly' => 1999,
                'max_students' => 300,
                'max_staff' => 30,
                'monthly_whatsapp_limit' => 3000,
                'features_json' => ['website', 'admissions', 'students', 'attendance', 'notices', 'whatsapp', 'portals'],
            ],
            [
                'name' => 'Growth Automation',
                'slug' => 'growth',
                'description' => 'Full fee automation with Razorpay, exam report cards, transport & analytics.',
                'price_monthly' => 3999,
                'max_students' => 1000,
                'max_staff' => 100,
                'monthly_whatsapp_limit' => 15000,
                'features_json' => array_values(array_diff($allModules, ['inventory', 'staff_payroll'])),
            ],
            [
                'name' => 'Enterprise SchoolOS',
                'slug' => 'enterprise',
                'description' => 'All modules enabled including inventory, payroll, custom domain & high-volume WhatsApp.',
                'price_monthly' => 6999,
                'max_students' => 5000,
                'max_staff' => 400,
                'monthly_whatsapp_limit' => 50000,
                'features_json' => $allModules,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan + ['is_active' => true]);
        }
    }
}
