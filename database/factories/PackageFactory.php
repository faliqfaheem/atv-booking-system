<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PackageFactory extends Factory
{
    public function definition(): array
    {
        $name = ucwords($this->faker->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(12),
            'duration_minutes' => 60,
            'price' => 100,
            'max_riders' => 6,
            'difficulty' => 'Beginner',
            'is_active' => true,
        ];
    }
}
