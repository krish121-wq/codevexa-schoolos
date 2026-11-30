<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'price_monthly' => fake()->randomElement([1999, 3999, 6999]),
            'max_students' => 500,
            'max_staff' => 50,
            'monthly_whatsapp_limit' => 5000,
            'features_json' => array_keys((array) config('schoolos.modules', [])),
            'is_active' => true,
        ];
    }
}
