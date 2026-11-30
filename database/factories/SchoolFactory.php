<?php

namespace Database\Factories;

use App\Enums\SchoolStatus;
use App\Models\Plan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' School';

        return [
            'plan_id' => Plan::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'admission_prefix' => strtoupper(Str::random(3)),
            'email' => fake()->companyEmail(),
            'primary_color' => '#0B7C8F',
            'accent_color' => '#F5A524',
            'timezone' => 'Asia/Kolkata',
            'default_locale' => 'en',
            'academic_year_label' => '2026-27',
            'whatsapp_driver' => 'log',
            'status' => SchoolStatus::Active,
            'is_demo' => false,
        ];
    }
}
